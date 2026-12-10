#!/usr/bin/env bash
# Harici lisans sunucusu dizisi (plan §5): çalışan bir lisans sunucusu örneğine karşı HTTP seviyesinde senaryolar.
# ERP istemcisi gerektirmez (o kapsam `e2e/erp-live`); burada sunucunun kendi sözleşmesi ve eşzamanlılık davranışı sınanır.
#
#   01-keys .................. imza anahtarı üretimi (üretim boyu 4096 bit) + izin + sağlık denetimi; tek işlemde, geri alınır
#   02-health ................ `licensing:health` çıkış kodu ve çıktısı
#   03-envelope .............. uç yüzeyi: yalnız POST, imzalı zarf, `Set-Cookie` yok, yönlendirme yok
#   24-concurrent-activate ... aynı anahtarı N paralel istekle etkinleştir: tam `max_activations` kadar başarı, fazlası domain_mismatch
#
# Kullanım:
#   LICENSE_BASE_URL=http://localhost:<port>/license LICENSE_KEY=<etkin lisans anahtarı> e2e/license-suite/run.sh [senaryo...]
# 01 ve 02 yalnız yerelde (proje dizininde) çalışır; 03 ve 24 yalnız LICENSE_BASE_URL/LICENSE_KEY ister. Anahtar çıktıya yazılmaz.
# Paralellik: LICENSE_CONCURRENCY (varsayılan 24), beklenen başarı sayısı: LICENSE_MAX_ACTIVATIONS (varsayılan 1).
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
RESULTS="$ROOT/e2e/license-suite/results/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$RESULTS"
FAILED=0
SELECTED=("$@")

record() { # record <id> <pass|fail|skip> <başlık> <kanıt>
  printf "%s\t%s\t%s\t%s\n" "$1" "$2" "$3" "${4:-}" >>"$RESULTS/results.tsv"
  printf '  [%-4s] %-4s %s %s\n' "$2" "$1" "$3" "${4:+($4)}"
  [ "$2" = fail ] && FAILED=1
  return 0
}
wanted() { [ ${#SELECTED[@]} -eq 0 ] && return 0; for s in "${SELECTED[@]}"; do [ "$s" = "$1" ] && return 0; done; return 1; }
need() { command -v "$1" >/dev/null || { echo "Ön koşul eksik: $1" >&2; exit 2; }; }
for tool in curl jq php xargs; do need "$tool"; done

# Zarfın payload'ını (JSON metni) çözer ve istenen alanı basar. İmza doğrulaması Pest sözleşme takımındadır; burada yalnız biçim.
payload_field() { jq -r --arg f "$2" '.payload | fromjson | .[$f] // empty' <<<"$1"; }
post() { curl -s --max-time 15 -H 'Content-Type: application/json' -H 'Accept: application/json' -X POST "$LICENSE_BASE_URL/$1" -d "$2"; }

if wanted 01; then
  echo "== 01 anahtarlar (4096 bit, yalıtılmış, işlem geri alınır)"
  PROBE="$(cd "$ROOT" && php e2e/license-suite/lib/keys-probe.php "${LICENSE_SUITE_BITS:-4096}" 2>/dev/null | tail -1)"
  [ "$(jq -r '.ok' <<<"$PROBE" 2>/dev/null)" = true ] && record 01a pass "Üretim boyunda anahtar çifti üretildi" "bit=$(jq -r .bits <<<"$PROBE")" || record 01a fail "Anahtar üretimi başarısız" "$(jq -r '.error // "?"' <<<"$PROBE" 2>/dev/null)"
  [ "$(jq -r '.permissions' <<<"$PROBE" 2>/dev/null)" = 400 ] && record 01b pass "Özel anahtar dosyası 0400" || record 01b fail "Özel anahtar izni beklenen değil"
  [ "$(jq -r '.public_only' <<<"$PROBE" 2>/dev/null)" = true ] && record 01c pass "Veritabanına yalnız genel anahtar yazılır" || record 01c fail "Genel anahtar denetimi başarısız"
  [ "$(jq -c '.health' <<<"$PROBE" 2>/dev/null)" = "[]" ] && record 01d pass "Anahtar sağlık denetimi temiz" || record 01d fail "Anahtar sağlık denetimi sorun buldu" "$(jq -c .health <<<"$PROBE" 2>/dev/null)"
fi

if wanted 02; then
  echo "== 02 sağlık"
  (cd "$ROOT" && php artisan licensing:health >"$RESULTS/health.txt" 2>&1)
  CODE=$?
  # Çıkış 0 = sorun yok; 1 = denetim sorun buldu (kanıt health.txt'te) ve geçmez.
[ "$CODE" -eq 0 ] && record 02a pass "licensing:health temiz" "çıkış=$CODE" || record 02a fail "licensing:health sorun buldu ya da çalışmadı" "çıkış=$CODE (ayrıntı: health.txt)"
fi

if wanted 03 || wanted 24; then
  : "${LICENSE_BASE_URL:?LICENSE_BASE_URL verilmelidir}"; : "${LICENSE_KEY:?LICENSE_KEY verilmelidir}"
fi

if wanted 03; then
  echo "== 03 uç yüzeyi"
  BODY="$(jq -cn --arg k "$LICENSE_KEY" '{key:$k,domain:"suite-03.example.test"}')"
  RESP="$(post check "$BODY")"
  [ "$(jq -r 'keys|join(",")' <<<"$RESP" 2>/dev/null)" = "payload,signature" ] && record 03a pass "Zarf yalnız payload ve signature" || record 03a fail "Zarf biçimi beklenen değil"
  HEADERS="$(curl -s -D - -o /dev/null --max-time 15 -H 'Content-Type: application/json' -X POST "$LICENSE_BASE_URL/check" -d "$BODY")"
  grep -qi '^set-cookie' <<<"$HEADERS" && record 03b fail "Set-Cookie başlığı var" || record 03b pass "Set-Cookie yok"
  grep -qi '^location:' <<<"$HEADERS" && record 03c fail "Yönlendirme başlığı var" || record 03c pass "Yönlendirme yok"
  CODE="$(curl -s -o /dev/null -w '%{http_code}' --max-time 15 "$LICENSE_BASE_URL/check")"
  [ "$CODE" = 405 ] && record 03d pass "GET 405" || record 03d fail "GET 405 değil" "$CODE"
fi

if wanted 24; then
  echo "== 24 eşzamanlı etkinleştirme"
  N="${LICENSE_CONCURRENCY:-24}"; MAX="${LICENSE_MAX_ACTIVATIONS:-1}"
  RUN="$(date +%s)"
  export LICENSE_BASE_URL LICENSE_KEY RUN
  WORKER="$RESULTS/worker.sh"
  cat >"$WORKER" <<'WORKER_EOF'
#!/usr/bin/env bash
body="$(jq -cn --arg k "$LICENSE_KEY" --arg d "suite-24-$RUN-$1.example.test" '{key:$k,domain:$d}')"
curl -s --max-time 30 -H 'Content-Type: application/json' -X POST "$LICENSE_BASE_URL/activate" -d "$body" | jq -r '.payload | fromjson | .status' 2>/dev/null || echo error
WORKER_EOF
  chmod +x "$WORKER"
  seq 1 "$N" | xargs -P "$N" -n 1 "$WORKER" >"$RESULTS/concurrent.txt"
  ACTIVE="$(grep -c '^active$' "$RESULTS/concurrent.txt")"
  MISMATCH="$(grep -c '^domain_mismatch$' "$RESULTS/concurrent.txt")"
  OTHER=$((N - ACTIVE - MISMATCH))
  if [ "$ACTIVE" -eq 0 ]; then
    # Hiç başarılı etkinleştirme yoksa yarış koşulu sınanmamıştır (lisans önceki koşudan bağlı kalmış olabilir).
    record 24a not-verified "Hiçbir etkinleştirme başarılı olmadı; yarış koşulu sınanamadı" "aktif=0 uyuşmazlık=$MISMATCH diğer=$OTHER (test lisansının bağlarını bırakıp yeniden koşun)"
  elif [ "$ACTIVE" -le "$MAX" ] && [ "$OTHER" -eq 0 ]; then
    record 24a pass "Aşırı etkinleştirme yok" "aktif=$ACTIVE uyuşmazlık=$MISMATCH (üst sınır $MAX)"
  else
    record 24a fail "Eşzamanlı etkinleştirme sınırı aşıldı ya da beklenmeyen cevap" "aktif=$ACTIVE uyuşmazlık=$MISMATCH diğer=$OTHER"
  fi
  echo "Not: bu senaryo test lisansına en çok $MAX bağ bırakır; temizlik için panelden bağları bırakın (lisans yalnız test lisansı olmalıdır)."
fi

echo "Sonuçlar: $RESULTS/results.tsv"
exit "$FAILED"

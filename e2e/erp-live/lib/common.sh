#!/usr/bin/env bash
# Ortak yardımcılar: sonuç kaydı, süreç/ağ bekleme, maskeleme. `run.sh` tarafından kaynak olarak yüklenir.

# Sonuç kaydı: record <kimlik> <pass|fail|skip|not-verified|info> <başlık> <kanıt>
record() {
  local id="$1" status="$2" title="$3" evidence="$4"
  jq -cn --arg id "$id" --arg status "$status" --arg title "$title" --arg evidence "$evidence" \
    '{id:$id,status:$status,title:$title,evidence:$evidence}' >> "$RESULTS_DIR/results.jsonl"
  printf '  [%-12s] %-6s %s\n' "$status" "$id" "$title"
  [ -n "$evidence" ] && printf '                       %s\n' "$evidence"
  return 0
}

# Beklenen == gerçek ise pass, değilse fail yazar.
expect_eq() {
  local id="$1" title="$2" expected="$3" actual="$4"
  if [ "$expected" = "$actual" ]; then
    record "$id" pass "$title" "beklenen=$expected gerçek=$actual"
  else
    record "$id" fail "$title" "beklenen=$expected gerçek=$actual"
    FAILED=1
  fi
}

# URL yanıt verene kadar bekler (en çok 60 sn).
wait_http() {
  local url="$1" i
  for i in $(seq 1 60); do
    curl -s -o /dev/null --max-time 2 "$url" && return 0
    sleep 1
  done
  return 1
}

# Yalnızca verilen portu dinleyen süreci durdurur (başka porta dokunmaz).
stop_port() {
  local pids
  pids="$(lsof -ti "tcp:$1" -sTCP:LISTEN 2>/dev/null || true)"
  [ -n "$pids" ] && kill $pids 2>/dev/null
  for _ in $(seq 1 10); do
    lsof -ti "tcp:$1" -sTCP:LISTEN >/dev/null 2>&1 || return 0
    sleep 0.5
  done
  # Çocuk işçiler SIGTERM'e geç yanıt verebilir: kalanlar zorla kapatılır.
  pids="$(lsof -ti "tcp:$1" -sTCP:LISTEN 2>/dev/null || true)"
  [ -n "$pids" ] && kill -9 $pids 2>/dev/null
  sleep 1
  ! lsof -ti "tcp:$1" -sTCP:LISTEN >/dev/null 2>&1
}

# Sihirbaz/komut çıktısında olabilecek lisans anahtarı biçimini maskeler (5x5 Crockford grupları).
mask() {
  sed -E 's/[0-9A-HJKMNP-TV-Z]{5}(-[0-9A-HJKMNP-TV-Z]{5}){4}/KEY-****-MASKED/g'
}

# Dizin ağacının özeti (storage, vendor, önbellek, node_modules, bağlantılar ve SQLite veri dosyaları hariç; veri kod değildir): geri dönüş kanıtı için.
tree_hash() {
  (cd "$1" && find . \( -path ./storage -o -path ./vendor -o -path ./bootstrap/cache -o -path ./node_modules -o -path ./public/storage \) -prune -o -type f ! -name '*.sqlite*' -print0 \
    | sort -z | xargs -0 shasum | shasum | cut -d' ' -f1)
}

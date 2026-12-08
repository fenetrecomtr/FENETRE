// Posta kutusu: gönderilen iletiler iletişim günlüğünde (`comms_outbound_messages`) saklanır; bu yardımcı oradan ileti ve bağlantı okur.
import { query } from './artisan.js';

/** İletişim günlüğündeki son ileti numarası (yeni iletileri eskilerden ayırmak için koşu öncesi alınır). */
export function lastMessageId() {
  return Number(query('select coalesce(max(id), 0) as id from comms_outbound_messages')[0].id);
}

/** Bir olay anahtarına ait, verilen numaradan sonraki en yeni iletinin HTML gövdesi (yoksa null). */
export function latestBody(event, afterId = 0) {
  const rows = query('select body_html from comms_outbound_messages where event = ? and id > ? order by id desc limit 1', [event, afterId]);
  return rows[0]?.body_html ?? null;
}

/** HTML içindeki, kalıba uyan ilk bağlantı (HTML varlıkları çözülmüş). */
export function extractLink(html, pattern) {
  const decoded = html.replaceAll('&amp;', '&');
  return decoded.match(new RegExp(`https?://[^\\s"'<>)]*${pattern}[^\\s"'<>)]*`))?.[0] ?? null;
}

/** Olay iletisi ve bağlantısı görünene dek yoklayarak bekler; bağlantıyı döndürür. */
export async function waitForLink(event, pattern, { afterId = 0, timeoutMs = 20_000 } = {}) {
  const deadline = Date.now() + timeoutMs;
  while (Date.now() < deadline) {
    const body = latestBody(event, afterId);
    const link = body ? extractLink(body, pattern) : null;
    if (link) return link;
    await new Promise((resolve) => setTimeout(resolve, 700));
  }
  throw new Error(`"${event}" iletisinde "${pattern}" bağlantısı görünmedi.`);
}

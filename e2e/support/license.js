// Lisans API yardımcıları: imzalı cevap doğrulama ve (ERP istemcisinin yaptığı gibi) HTTP üzerinden çağrı.
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { STORAGE_DIR } from './env.js';

/** Sunucunun imza anahtarının genel yarısı (test örneğinin geçici anahtar dizininden türetilir). */
export function publicKeyPem() {
  const dir = path.join(STORAGE_DIR, 'keys');
  const file = fs.readdirSync(dir).find((name) => name.endsWith('.pem'));
  if (!file) throw new Error('İmza anahtarı bulunamadı.');
  return crypto.createPublicKey(fs.readFileSync(path.join(dir, file))).export({ type: 'spki', format: 'pem' });
}

/** `{payload, signature}` cevabının RSA-SHA256 imzasını doğrular ve yükü çözümler. */
export function verifySigned(answer) {
  const valid = crypto.verify('sha256', Buffer.from(answer.payload), publicKeyPem(), Buffer.from(answer.signature, 'base64'));
  return { valid, payload: JSON.parse(answer.payload) };
}

/** Lisans API'sine JSON gövde gönderir. */
export async function licenseCall(request, action, body) {
  return request.post(`/license/${action}`, { data: body, headers: { accept: 'application/json' } });
}

export const keyHash = (key) => crypto.createHash('sha256').update(key).digest('hex');

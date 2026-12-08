// RFC 6238 TOTP (SHA-1, 6 hane, 30 sn) — paket kullanılmadan elle uygulanır.
import crypto from 'node:crypto';

const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
const STEP_MS = 30_000;

export const currentStep = (now = Date.now()) => Math.floor(now / STEP_MS);

/** Verilen Base32 sır ve adım için 6 haneli kod. */
export function totpCode(secret, step = currentStep()) {
  let bits = '';
  for (const char of secret.replace(/=+$/, '')) bits += B32.indexOf(char).toString(2).padStart(5, '0');
  const key = Buffer.from((bits.match(/.{8}/g) ?? []).map((byte) => parseInt(byte, 2)));
  const counter = Buffer.alloc(8);
  counter.writeBigUInt64BE(BigInt(step));
  const hmac = crypto.createHmac('sha1', key).update(counter).digest();
  const offset = hmac[hmac.length - 1] & 0x0f;
  return String((hmac.readUInt32BE(offset) & 0x7fffffff) % 1_000_000).padStart(6, '0');
}

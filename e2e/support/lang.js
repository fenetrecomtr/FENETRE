// Çeviri çözümü: metinler testlere gömülmez, `lang/` dosyalarından `e2e:lang` komutuyla okunur.
import { artisan } from './artisan.js';

const cache = new Map();

/** `t('monitoring.states.up', 'tr')` -> o dildeki metin. */
export function t(key, locale = 'tr') {
  const cacheKey = `${locale}:${key}`;
  if (!cache.has(cacheKey)) cache.set(cacheKey, JSON.parse(artisan(['e2e:lang', locale, key]).trim()));
  return cache.get(cacheKey);
}

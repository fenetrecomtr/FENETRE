/**
 * Lighthouse kapısı: verilen sayfalar performans >= 90, erişilebilirlik >= 95 ve düzen kayması (CLS) <= 0,1 sağlamalıdır.
 *
 * Kullanım:
 *   node deploy/scripts/lighthouse-gate.mjs https://ornek.test/ https://ornek.test/iletisim/
 *   node deploy/scripts/lighthouse-gate.mjs --upstream=http://127.0.0.1:1116 --host=ornek.test /tr /en
 *
 * `--upstream` verilirse yerel örnek, üretim vekili gibi davranan küçük bir ara sunucudan ölçülür: alan adı ve
 * `X-Forwarded-Proto: https` eklenir, mutlak adresler ara sunucuya çevrilir, metin yanıtları Nginx şablonundaki gibi sıkıştırılır.
 *
 * Ara sunucu yalnız `--upstream` makinesine bağlanır: istekteki ham yol aynen iletilir, hedef makineyi değiştiremez.
 * Tarayıcı kum havuzu yalnız CI'da kök kullanıcıyla koşulurken kapatılır (kum havuzu orada başlatılamaz).
 *
 * Çıkış kodu: 0 geçti · 1 eşik aşıldı ya da ölçüm başarısız · 3 tarayıcı bulunamadı · 2 kullanım hatası.
 */
import { createServer, request as httpRequest } from 'node:http';
import { existsSync, realpathSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
import { gzipSync } from 'node:zlib';

const THRESHOLDS = { performance: 0.9, accessibility: 0.95, cls: 0.1 };
const TEXT_TYPES = /^(text\/|application\/(javascript|json|ld\+json|manifest\+json|xml|rss\+xml|atom\+xml)|image\/svg\+xml)/;

/**
 * İletilen isteğin hedefi: makine ve kapı daima `upstream`ten gelir. Ham yol URL olarak çözülmez; `//baska-makine/x` gibi bir
 * istek de yalnız yoldur.
 */
export function upstreamTarget(upstream, rawPath) {
    const { protocol, hostname, port } = new URL(upstream);

    return { protocol, hostname, port, path: rawPath?.startsWith('/') ? rawPath : '/' };
}

/** Tarayıcı bayrakları; `--no-sandbox` yalnız CI'da kök kullanıcı için. */
export function chromeFlags(env, uid) {
    const flags = ['--headless=new', '--no-first-run'];

    return env.CI && uid === 0 ? [...flags, '--no-sandbox'] : flags;
}

/** Üretim vekilinin yerel karşılığı; döndürdüğü kök adresle sayfa yolları birleştirilir. */
function startProxy(upstream, host) {
    const server = createServer((incoming, outgoing) => {
        const origin = `http://127.0.0.1:${server.address().port}`;
        const forward = httpRequest(
            {
                ...upstreamTarget(upstream, incoming.url),
                method: incoming.method,
                headers: { ...incoming.headers, host, 'x-forwarded-proto': 'https', 'accept-encoding': 'identity' },
            },
            (answer) => {
                const chunks = [];
                answer.on('data', (chunk) => chunks.push(chunk));
                answer.on('end', () => {
                    const headers = { ...answer.headers };
                    const type = String(headers['content-type'] ?? '');
                    let body = Buffer.concat(chunks);
                    const local = (value) => value.replaceAll(`https://${host}`, origin).replaceAll(`//${host}`, `//127.0.0.1:${server.address().port}`);

                    delete headers['strict-transport-security'];
                    delete headers['content-length'];
                    delete headers['transfer-encoding'];

                    if (headers.location) {
                        headers.location = local(String(headers.location));
                    }

                    if (headers['content-security-policy']) {
                        headers['content-security-policy'] = local(String(headers['content-security-policy'])).replace(/upgrade-insecure-requests;?/g, '');
                    }

                    if (TEXT_TYPES.test(type)) {
                        body = Buffer.from(local(body.toString('utf8')), 'utf8');

                        if (String(incoming.headers['accept-encoding'] ?? '').includes('gzip') && body.length >= 1024) {
                            body = gzipSync(body, { level: 5 });
                            headers['content-encoding'] = 'gzip';
                        }
                    }

                    if (incoming.url.startsWith('/build/')) {
                        headers['cache-control'] = 'public, max-age=31536000, immutable';
                    }

                    outgoing.writeHead(answer.statusCode, { ...headers, 'content-length': body.length });
                    outgoing.end(body);
                });
            },
        );

        forward.on('error', () => {
            outgoing.writeHead(502);
            outgoing.end();
        });
        incoming.pipe(forward);
    });

    return new Promise((resolve) => server.listen(0, '127.0.0.1', () => resolve(server)));
}

async function main(args) {
    const options = {};
    const targets = [];

    for (const argument of args) {
        const option = argument.match(/^--(upstream|host)=(.+)$/);

        if (option) {
            options[option[1]] = option[2];
        } else {
            targets.push(argument);
        }
    }

    if (targets.length === 0 || (options.upstream && !options.host)) {
        console.error('Kullanım: lighthouse-gate.mjs [--upstream=URL --host=ALAN] SAYFA...');

        return 2;
    }

    // Ağır bağımlılıklar yalnız ölçüm koşusunda yüklenir; yardımcılar tek başına içe aktarılıp sınanabilir.
    const chromeLauncher = await import('chrome-launcher');
    const { default: lighthouse } = await import('lighthouse');
    const { chromium } = await import('@playwright/test');

    const executable = chromium.executablePath();

    if (!existsSync(executable)) {
        console.error('Tarayıcı bulunamadı (npx playwright install chromium).');
        return 3;
    }

    const proxy = options.upstream ? await startProxy(options.upstream, options.host) : null;
    const base = proxy ? `http://127.0.0.1:${proxy.address().port}` : '';
    const chrome = await chromeLauncher.launch({ chromePath: executable, chromeFlags: chromeFlags(process.env, process.getuid?.()) });
    let failed = false;

    try {
        for (const target of targets) {
            const run = await lighthouse(base + target, { port: chrome.port, output: 'json', logLevel: 'error', onlyCategories: ['performance', 'accessibility'] });
            const report = run?.lhr;

            if (!report || report.runtimeError) {
                console.log(`FAIL ${target} ölçülemedi: ${report?.runtimeError?.message ?? 'sonuç yok'}`);
                failed = true;

                continue;
            }

            const performance = report.categories.performance.score ?? 0;
            const accessibility = report.categories.accessibility.score ?? 0;
            const cls = report.audits['cumulative-layout-shift'].numericValue ?? 1;
            const passed = performance >= THRESHOLDS.performance && accessibility >= THRESHOLDS.accessibility && cls <= THRESHOLDS.cls;

            failed ||= !passed;
            console.log(`${passed ? 'PASS' : 'FAIL'} ${target} performans=${Math.round(performance * 100)} erişilebilirlik=${Math.round(accessibility * 100)} cls=${cls.toFixed(3)}`);

            if (!passed) {
                const weak = Object.values(report.audits).filter((audit) => audit.score !== null && audit.score < 0.9 && audit.scoreDisplayMode !== 'informative');
                console.log(`  zayıf denetimler: ${weak.map((audit) => audit.id).slice(0, 12).join(', ')}`);
            }
        }
    } finally {
        await chrome.kill();
        proxy?.close();
    }

    return failed ? 1 : 0;
}

if (process.argv[1] && import.meta.url === pathToFileURL(realpathSync(process.argv[1])).href) {
    process.exit(await main(process.argv.slice(2)));
}

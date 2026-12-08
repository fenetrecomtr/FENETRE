// Kukla sağlayıcı (1115): iyzico uçlarını taklit eder, barındırılan ödeme sayfasını sunar, imzalı webhook gönderir
// Gerçek ağa çıkmaz.
//
// Sırlar komut satırı ortamından gelir (E2E_IYZICO_API_KEY, E2E_IYZICO_SECRET, E2E_PUPPET_TOKEN, E2E_APP_URL);
// kontrol uçları `X-Puppet-Token` başlığı ister.
import crypto from 'node:crypto';
import http from 'node:http';

const PORT = Number(process.env.E2E_PUPPET_PORT ?? 1115);
const APP_URL = process.env.E2E_APP_URL;
const API_KEY = process.env.E2E_IYZICO_API_KEY;
const SECRET = process.env.E2E_IYZICO_SECRET;
const TOKEN = process.env.E2E_PUPPET_TOKEN;
const PREFIX = '/sandbox';

/** token -> oturum */
const sessions = new Map();
/** paymentId -> ödeme */
const payments = new Map();
/** Uygulamanın kukladan yaptığı çağrıların kaydı (sınanabilir). */
const calls = [];
let sequence = 1000;

const json = (res, status, body, headers = {}) => {
  res.writeHead(status, { 'content-type': 'application/json', ...headers });
  res.end(JSON.stringify(body));
};

const readBody = (req) => new Promise((resolve) => {
  const chunks = [];
  req.on('data', (c) => chunks.push(c));
  req.on('end', () => resolve(Buffer.concat(chunks).toString('utf8')));
});

/** Sağlayıcının `IYZWSv2` imzasını doğrular: HMAC-SHA256(rastgele anahtar + yol + gövde). */
function verifyAuthorization(req, path, body) {
  const header = req.headers.authorization ?? '';
  if (!header.startsWith('IYZWSv2 ')) return false;
  const decoded = Buffer.from(header.slice(8), 'base64').toString('utf8');
  const parts = Object.fromEntries(decoded.split('&').map((p) => p.split(/:(.*)/s).slice(0, 2)));
  if (parts.apiKey !== API_KEY) return false;
  const expected = crypto.createHmac('sha256', SECRET).update(parts.randomKey + path + body).digest('hex');
  return expected === parts.signature;
}

/** Webhook imzası: `HMAC-SHA256(secret + tür + paymentId + token + conversationId + durum)` (uygulamanın doğrulamasıyla aynı sıra). */
function webhookSignature({ type, paymentId, token, conversationId, status }) {
  return crypto.createHmac('sha256', SECRET).update(SECRET + type + paymentId + token + conversationId + status).digest('hex');
}

async function sendWebhook(payment, { tamper = false } = {}) {
  const event = {
    iyziEventType: 'CHECKOUT_FORM_AUTH',
    paymentId: String(payment.paymentId),
    paymentConversationId: payment.conversationId,
    status: payment.status,
    token: payment.token,
    iyziReferenceCode: payment.webhookReference,
    iyziEventTime: Date.now(),
  };
  const signature = webhookSignature({ type: event.iyziEventType, paymentId: event.paymentId, token: event.token, conversationId: event.paymentConversationId, status: event.status });
  const response = await fetch(`${APP_URL}/hooks/payments/iyzico`, {
    method: 'POST',
    headers: { 'content-type': 'application/json', 'x-iyz-signature-v3': tamper ? signature.replace(/.$/, (c) => (c === '0' ? '1' : '0')) : signature },
    body: JSON.stringify(event),
  });
  return { status: response.status, body: await response.text() };
}

const page = (title, body) => `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${title}</title></head>
<body><main><h1>${title}</h1>${body}</main></body></html>`;

async function handleProvider(req, res, path) {
  const body = await readBody(req);
  calls.push({ at: Date.now(), path, body: body.slice(0, 2000) });
  if (!verifyAuthorization(req, path, body)) return json(res, 401, { status: 'failure', errorCode: '1000', errorMessage: 'invalid signature' });
  const data = body ? JSON.parse(body) : {};

  if (path === '/payment/iyzipos/checkoutform/initialize/auth/ecom') {
    const token = crypto.randomBytes(16).toString('hex');
    sessions.set(token, { token, conversationId: data.conversationId, price: data.price, paidPrice: data.paidPrice, currency: data.currency, callbackUrl: data.callbackUrl, buyer: data.buyer, state: 'created' });
    return json(res, 200, { status: 'success', token, tokenExpireTime: 1800, paymentPageUrl: `http://127.0.0.1:${PORT}/pay/${token}` });
  }

  if (path === '/payment/iyzipos/checkoutform/auth/ecom/detail') {
    const session = sessions.get(data.token);
    if (!session) return json(res, 200, { status: 'failure', errorCode: '5', errorMessage: 'token not found' });
    if (session.state === 'paid') {
      return json(res, 200, { status: 'success', paymentStatus: 'SUCCESS', paymentId: String(session.paymentId), conversationId: session.conversationId, price: session.price, paidPrice: session.paidPrice, currency: session.currency, cardAssociation: 'VISA', lastFourDigits: '0008', cardToken: 'e2e-card-token', cardUserKey: 'e2e-card-user' });
    }
    if (session.state === 'failed') return json(res, 200, { status: 'success', paymentStatus: 'FAILURE', conversationId: session.conversationId, price: session.price, paidPrice: session.paidPrice, currency: session.currency, errorCode: '10051', errorMessage: 'insufficient funds' });
    return json(res, 200, { status: 'success', paymentStatus: '', conversationId: session.conversationId, price: session.price, paidPrice: session.paidPrice, currency: session.currency });
  }

  if (path === '/payment/detail') {
    const payment = payments.get(String(data.paymentId));
    if (!payment) return json(res, 200, { status: 'failure', errorCode: '5', errorMessage: 'payment not found' });
    return json(res, 200, { status: 'success', paymentStatus: 'SUCCESS', paymentId: String(payment.paymentId), price: payment.price, paidPrice: payment.paidPrice, currency: payment.currency, cardAssociation: 'VISA', lastFourDigits: '0008' });
  }

  if (path === '/v2/payment/refund') {
    const payment = payments.get(String(data.paymentId));
    if (!payment) return json(res, 200, { status: 'failure', errorCode: '5', errorMessage: 'payment not found' });
    payment.refunded = (payment.refunded ?? 0) + Number(data.price);
    return json(res, 200, { status: 'success', hostReference: `e2e-refund-${++sequence}`, price: data.price });
  }

  return json(res, 404, { status: 'failure', errorCode: '404', errorMessage: 'unknown endpoint' });
}

async function handlePay(req, res, url) {
  const token = url.pathname.split('/')[2];
  const session = sessions.get(token);
  if (!session) {
    res.writeHead(404, { 'content-type': 'text/html' });
    return res.end(page('Not found', '<p>Unknown payment token.</p>'));
  }

  if (req.method === 'GET') {
    res.writeHead(200, { 'content-type': 'text/html' });
    return res.end(page('Sandbox payment', `<p id="amount">${session.paidPrice} ${session.currency}</p>
<form method="post" action="/pay/${token}/result"><button type="submit" name="result" value="success">Pay</button> <button type="submit" name="result" value="failure">Decline</button></form>`));
  }

  const form = new URLSearchParams(await readBody(req));
  const success = form.get('result') === 'success';
  session.state = success ? 'paid' : 'failed';
  const payment = { paymentId: ++sequence, token, conversationId: session.conversationId, price: session.price, paidPrice: session.paidPrice, currency: session.currency, status: success ? 'SUCCESS' : 'FAILURE', webhookReference: crypto.randomUUID() };
  session.paymentId = payment.paymentId;
  if (success) payments.set(String(payment.paymentId), payment);
  session.payment = payment;
  const hook = await sendWebhook(payment).catch((error) => ({ status: 0, body: String(error) }));
  calls.push({ at: Date.now(), path: 'webhook:auto', body: JSON.stringify(hook) });
  res.writeHead(303, { location: session.callbackUrl });
  res.end();
}

async function handleControl(req, res, url) {
  if (req.headers['x-puppet-token'] !== TOKEN) return json(res, 403, { error: 'forbidden' });
  const body = req.method === 'POST' ? JSON.parse((await readBody(req)) || '{}') : {};

  if (url.pathname === '/control/state') {
    return json(res, 200, { sessions: [...sessions.values()].map(({ token, conversationId, state, paymentId }) => ({ token, conversationId, state, paymentId })), calls: calls.slice(-50) });
  }
  if (url.pathname === '/control/webhook') {
    const payment = [...sessions.values()].map((s) => s.payment).find((p) => p && String(p.paymentId) === String(body.paymentId));
    if (!payment) return json(res, 404, { error: 'payment not found' });
    return json(res, 200, await sendWebhook(payment, { tamper: body.tamper === true }));
  }
  return json(res, 404, { error: 'unknown control endpoint' });
}

http.createServer(async (req, res) => {
  const url = new URL(req.url, `http://127.0.0.1:${PORT}`);
  try {
    if (url.pathname === '/health') return json(res, 200, { ok: true });
    if (url.pathname.startsWith('/control/')) return await handleControl(req, res, url);
    if (url.pathname.startsWith('/pay/')) return await handlePay(req, res, url);
    if (req.method === 'POST' && url.pathname.startsWith(PREFIX + '/')) return await handleProvider(req, res, url.pathname.slice(PREFIX.length));
    return json(res, 404, { error: 'not found' });
  } catch (error) {
    return json(res, 500, { error: String(error) });
  }
}).listen(PORT, '127.0.0.1');

import { stop } from './stack.js';

export default async function globalTeardown() {
  if (process.env.E2E_REUSE === '1') return;
  await stop();
}

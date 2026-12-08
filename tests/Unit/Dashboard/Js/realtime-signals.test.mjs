/**
 * İstemci sinyal birleştirmesi birim testi. Çalıştırma (ek paket gerekmez, Node yerleşik test koşucusu):
 *   node --test tests/Unit/Dashboard/Js/
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';

import { createSignalGate } from '../../../../resources/js/panel/modules/realtime-signals.js';

/** Sahte saat ve zamanlayıcı: `advance(ms)` zamanı ilerletir ve süresi dolan zamanlayıcıları çalıştırır. */
function harness(gapMs = 1000) {
    let time = 100000;
    const timers = [];
    const calls = [];
    const notify = createSignalGate({
        gapMs,
        now: () => time,
        setTimer: (callback, delay) => timers.push({ callback, at: time + delay }),
        dispatch: (domain, epoch) => calls.push([domain, epoch]),
    });

    const advance = (ms) => {
        time += ms;
        timers.filter((timer) => timer.at <= time).forEach((timer) => {
            timers.splice(timers.indexOf(timer), 1);
            timer.callback();
        });
    };

    return { notify, advance, calls };
}

test('the first signal for a domain is dispatched immediately', () => {
    const { notify, calls } = harness();

    notify('customers', 2);

    assert.deepEqual(calls, [['customers', 2]]);
});

test('signals inside the window are merged into one trailing dispatch with the latest epoch', () => {
    const { notify, advance, calls } = harness();

    notify('customers', 2);
    notify('customers', 3);
    notify('customers', 4);
    assert.equal(calls.length, 1);

    advance(1000);

    assert.deepEqual(calls, [['customers', 2], ['customers', 4]]);
});

test('the last change inside the window is never swallowed', () => {
    const { notify, advance, calls } = harness();

    notify('payments', 5);
    advance(400);
    notify('payments', 6);
    advance(1000);

    assert.deepEqual(calls.at(-1), ['payments', 6]);
});

test('a signal older than one already seen is ignored', () => {
    const { notify, advance, calls } = harness();

    notify('licenses', 9);
    advance(2000);
    notify('licenses', 7);
    advance(2000);

    assert.deepEqual(calls, [['licenses', 9]]);
});

test('domains are throttled independently', () => {
    const { notify, calls } = harness();

    notify('customers', 2);
    notify('licenses', 2);

    assert.equal(calls.length, 2);
});

test('the polling wildcard and epoch-less signals always pass the ordering check', () => {
    const { notify, advance, calls } = harness();

    notify('customers', 10);
    advance(2000);
    notify('*');
    advance(2000);
    notify('customers');

    assert.deepEqual(calls.map(([domain]) => domain), ['customers', '*', 'customers']);
});

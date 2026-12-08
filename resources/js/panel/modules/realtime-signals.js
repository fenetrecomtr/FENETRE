/**
 * "Alan değişti" sinyallerinin istemci tarafı birleştirmesi (saf mantık; tarayıcı ve Livewire'a bağlı değildir).
 *
 * Kurallar:
 *  - Alan başına en çok `gapMs` aralıkla bir yenileme gönderilir.
 *  - Aralık İÇİNDE gelen sinyaller atılmaz: en güncel çağ saklanır ve aralık bitince TEK izleyen (trailing) yenileme
 *    çıkar; böylece art arda değişikliklerin sonuncusu asla kaybolmaz.
 *  - Daha önce görülenden ESKİ çağlı (sıra dışı gelen) sinyal yok sayılır. `*` (yoklama) ve çağsız (0) sinyal her zaman geçer.
 */
export function createSignalGate({ gapMs, now = () => Date.now(), setTimer = setTimeout, dispatch }) {
    const lastDispatch = new Map();
    const timers = new Map();
    const trailingEpoch = new Map();
    const highestEpoch = new Map();

    const fire = (domain, epoch) => {
        lastDispatch.set(domain, now());
        dispatch(domain, epoch);
    };

    return function notify(domain, epoch = 0) {
        if (epoch > 0 && domain !== '*') {
            if (epoch < (highestEpoch.get(domain) ?? 0)) {
                return;
            }

            highestEpoch.set(domain, epoch);
        }

        const wait = gapMs - (now() - (lastDispatch.get(domain) ?? Number.NEGATIVE_INFINITY));

        if (wait <= 0) {
            fire(domain, epoch);

            return;
        }

        trailingEpoch.set(domain, Math.max(epoch, trailingEpoch.get(domain) ?? 0));

        if (!timers.has(domain)) {
            timers.set(
                domain,
                setTimer(() => {
                    timers.delete(domain);
                    const latest = trailingEpoch.get(domain) ?? 0;
                    trailingEpoch.delete(domain);
                    fire(domain, latest);
                }, wait),
            );
        }
    };
}

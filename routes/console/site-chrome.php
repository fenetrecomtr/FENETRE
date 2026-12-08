<?php

use App\Site\Rendering\Chrome\ChromeStateWatcher;
use Illuminate\Support\Facades\Schedule;

/*
| Sayfa kabuğunda zamanla değişen çıktı (duyuru bandının başlangıç/bitiş anı, telif yılı) panelde kayıt değişmeden de
| değişir. Sayfa önbelleği anahtarı yalnız `SeoEpoch` sayacına bağlı olduğundan, durum değişince sayaç artırılır:
| süresi dolan duyuru önbellekteki sayfalarda kalmaz.
*/
Schedule::call(fn (): bool => app(ChromeStateWatcher::class)->sync())
    ->name('site-chrome-time-state')
    ->everyMinute()
    ->withoutOverlapping();

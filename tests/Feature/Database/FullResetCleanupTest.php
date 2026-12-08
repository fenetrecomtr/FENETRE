<?php

use App\Support\Database\DropPublishedTablesAfterFullReset;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

/*
| Tam geri alma sonrası temizlik: karar migration kaydı boşken verilir; kısmi geri alma, ileri migration ve `--pretend`
| paket tablolarına dokunmaz. Şema değiştiren sınama sahte bir şema cephesiyle yapılır (test veritabanı bozulmaz).
*/

it('listens for the end of a migration run', function () {
    Event::fake();

    Event::assertListening(MigrationsEnded::class, DropPublishedTablesAfterFullReset::class);
});

it('drops the published tables only after a real rollback that left no migration record', function () {
    Schema::partialMock()->shouldReceive('hasTable')->andReturnTrue();
    Schema::shouldReceive('dropIfExists')->once()->with('media');
    Schema::shouldReceive('dropIfExists')->once()->with('activity_log');
    Schema::shouldReceive('dropIfExists')->once()->with('settings');
    DB::shouldReceive('table')->with('migrations')->andReturn(Mockery::mock(['exists' => false]));

    (new DropPublishedTablesAfterFullReset)->handle(new MigrationsEnded('down'));
});

it('keeps the tables on partial rollback, forward migration and pretend runs', function (MigrationsEnded $event) {
    Schema::partialMock()->shouldReceive('hasTable')->andReturnTrue();
    Schema::shouldReceive('dropIfExists')->never();

    (new DropPublishedTablesAfterFullReset)->handle($event);
})->with([
    'partial rollback' => fn () => new MigrationsEnded('down'),
    'forward' => fn () => new MigrationsEnded('up'),
    'pretend' => fn () => new MigrationsEnded('down', ['pretend' => true]),
]);

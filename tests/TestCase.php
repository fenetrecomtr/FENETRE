<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\TestSafety;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Başlatıcı ortam değişkenini denetler; burada uygulamanın gerçekten bağlandığı veritabanı doğrulanır.
        TestSafety::assertTestDatabase((string) config('database.connections.'.config('database.default').'.database'));

        // Livewire'ın "bu istekte bileşen çizildi" durumu statiktir ve testler arasında süreçte kalır;
        // sıfırlanmazsa bağımsız (bileşensiz) sayfalara otomatik betik enjekte edilir.
        Livewire::flushState();

        // Medya, tohum ve panel yükleme testleri geliştirme verisinin bulunduğu gerçek `storage/app/public` ve
        // `storage/app/private` dizinlerine yazmasın.
        Storage::fake('public');
        Storage::fake('local');

        // Testler gerçek ağ çağrısı yapmaz: sahtelenmemiş her HTTP isteği hata verir (kazara dış servis çağrısı sessiz geçmesin).
        Http::preventStrayRequests();
    }
}

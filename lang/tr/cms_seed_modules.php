<?php

/*
| Modül profili tohum içeriği: katalogdaki her modül için sayfa metni. Fiyat ve kapsam katalogdan okunur;
| burada yalnızca anlatım bulunur. `CmsModuleProfileSeeder` ilk kurulumda yazar, sonrasında panelden düzenlenir.
*/

return [
    'cta' => [
        'title' => 'Bu Modül İşinize Uyar mı?',
        'text' => 'Çalışma biçiminizi anlatın; modülün süreçlerinize nasıl oturacağını birlikte değerlendirelim.',
        'primary' => 'Bize Ulaşın',
        'secondary' => 'Fiyatları İnceleyin',
    ],

    'modules' => [
        'production' => [
            'slug' => 'uretim',
            'headline' => 'Üretim',
            'tagline' => 'İş emirlerinden kalite kontrole, atölyenin tüm akışı.',
            'summary' => 'İş emirleri, reçeteler, istasyonlar, kapasite planı ve kalite kontrol. Stokla bağlantılı üretim yönetimi.',
            'seo_title' => 'Üretim Modülü: İş Emri, Reçete ve Kapasite',
            'body' => '<p>Üretim modülü, satış siparişinden bitmiş ürüne uzanan atölye akışını stokla aynı kayıtta yönetir. Hangi işin hangi istasyonda, hangi malzemeyle ve hangi sırayla yapılacağı tek planda görünür.</p><h2>Neler Yapabilirsiniz?</h2><ul><li>Ürün reçetelerini tanımlayıp malzeme ihtiyacını otomatik hesaplamak</li><li>İş emirlerini istasyonlara ve kapasiteye göre planlamak</li><li>İstasyon ekranlarından üretimi ve kalite sonuçlarını kaydetmek</li></ul><p>Modül, çekirdekteki stok yönetimine bağlıdır; tüketilen malzeme ve üretilen ürün stok hareketi olarak işlenir.</p>',
            'features' => [
                ['title' => 'İş Emirleri', 'text' => 'Siparişlerden iş emri oluşturun, durumunu ve sorumlusunu izleyin.'],
                ['title' => 'Ürün Reçeteleri', 'text' => 'Reçeteye göre malzeme ihtiyacını hesaplayın ve eksikleri önceden görün.'],
                ['title' => 'İstasyon ve Kapasite', 'text' => 'İstasyon bazlı plan ve kapasite panosuyla iş yükünü dengeleyin.'],
                ['title' => 'Kalite Kontrol', 'text' => 'Üretim aşamalarında kalite sonuçlarını kaydedin ve uygunsuzlukları izleyin.'],
            ],
        ],
        'service_field' => [
            'slug' => 'servis-ve-saha',
            'headline' => 'Servis ve Saha',
            'tagline' => 'Servis talebinden montaja, sahadaki tüm işler tek yerde.',
            'summary' => 'Servis talepleri, garanti takibi, saha ziyaretleri, montaj kayıtları, yedek parça ve bilgi bankası.',
            'seo_title' => 'Servis ve Saha Modülü: Talep, Garanti, Montaj',
            'body' => '<p>Servis ve Saha modülü, müşteriden gelen talebi sahadaki ekibe ve oradan faturaya taşır. Garanti durumu, kullanılan yedek parça ve yapılan iş aynı kayıtta toplanır.</p><h2>Neler Yapabilirsiniz?</h2><ul><li>Servis taleplerini sorumlulara ve çözüm sürelerine göre yönetmek</li><li>Saha personeline ziyaret ve montaj görevi atamak</li><li>Garanti kayıtlarını ve yedek parça kullanımını izlemek</li></ul><p>Saha ekibi görevlerini kendi portalından ve telefondan takip eder. Modül, stok ve personel kayıtlarını kullanır.</p>',
            'features' => [
                ['title' => 'Servis Talepleri', 'text' => 'Talepleri kuyrukta toplayın, atayın ve çözüm süresini izleyin.'],
                ['title' => 'Garanti Takibi', 'text' => 'Ürünün garanti durumu servis kaydında otomatik görünür.'],
                ['title' => 'Saha Ziyaretleri ve Montaj', 'text' => 'Ziyaret ve montaj görevlerini ekibe atayın, sonucu sahadan kaydedin.'],
                ['title' => 'Yedek Parça ve Bilgi Bankası', 'text' => 'Kullanılan parçaları stoktan düşün, çözüm bilgilerini ortak bilgi bankasında tutun.'],
            ],
        ],
        'hr' => [
            'slug' => 'insan-kaynaklari',
            'headline' => 'İnsan Kaynakları',
            'tagline' => 'İzinden bordroya, personel süreçlerinin tamamı.',
            'summary' => 'İzin ve mesai, puantaj ve vardiya, bordro, masraf, performans, işe alım ve evrak yönetimi.',
            'seo_title' => 'İnsan Kaynakları Modülü: İzin, Puantaj, Bordro',
            'body' => '<p>İnsan Kaynakları modülü, çekirdekteki personel kaydının üzerine çalışma düzenini ve ücret süreçlerini ekler. Personelin izni, mesaisi ve masrafı aynı kişi kartında toplanır.</p><h2>Neler Yapabilirsiniz?</h2><ul><li>İzin ve mesai taleplerini onay akışıyla yönetmek</li><li>Puantaj ve vardiya planı hazırlamak</li><li>Bordro ve masraf süreçlerini kayıt altına almak</li></ul><p>İşe alım, performans değerlendirme ve personel evrakları da modülün kapsamındadır.</p>',
            'features' => [
                ['title' => 'İzin ve Mesai', 'text' => 'Talepleri onay akışından geçirin, bakiyeleri otomatik izleyin.'],
                ['title' => 'Puantaj ve Vardiya', 'text' => 'Çalışma saatlerini ve vardiya planlarını tek yerden yönetin.'],
                ['title' => 'Bordro ve Masraf', 'text' => 'Ücret hesaplarını ve personel masraflarını kayıtlı süreçlerle yürütün.'],
                ['title' => 'İşe Alım ve Performans', 'text' => 'Adayları ve değerlendirme dönemlerini aynı sistemde takip edin.'],
            ],
        ],
        'accounting' => [
            'slug' => 'muhasebe',
            'headline' => 'Muhasebe',
            'tagline' => 'Çift taraflı kayıt düzeniyle tam muhasebe.',
            'summary' => 'Hesap planı, yevmiye fişleri, mizan, defter, finansal tablolar, dönem kapanışı ve mutabakat.',
            'seo_title' => 'Muhasebe Modülü: Hesap Planı, Fiş ve Mizan',
            'body' => '<p>Muhasebe modülü, çekirdekteki finans temelinin üzerine çift taraflı defter düzenini kurar. Satış ve satın alma belgelerinden doğan hareketler muhasebe fişlerine aktarılır.</p><h2>Neler Yapabilirsiniz?</h2><ul><li>Hesap planını işletmenize göre düzenlemek</li><li>Fişleri girmek ve mizan ile defter çıktısı almak</li><li>Dönem kapanışı yapmak ve hesap mutabakatlarını izlemek</li></ul><p>Kapatılan döneme geriye dönük kayıt girilemez; düzeltmeler ters kayıtla yapılır.</p>',
            'features' => [
                ['title' => 'Hesap Planı', 'text' => 'Hesap ağacını işletmenize göre kurun ve düzenleyin.'],
                ['title' => 'Fişler ve Defter', 'text' => 'Yevmiye fişlerini girin, defter ve mizanı anında alın.'],
                ['title' => 'Finansal Tablolar', 'text' => 'Bilanço ve gelir tablosu gibi raporları kayıtlardan üretin.'],
                ['title' => 'Dönem Kapanışı ve Mutabakat', 'text' => 'Dönemi kilitleyin, hesap mutabakatlarını düzenli kontrol edin.'],
            ],
        ],
        'automation' => [
            'slug' => 'otomasyon',
            'headline' => 'Otomasyon',
            'tagline' => 'Tekrarlanan işleri kurallara bağlayın.',
            'summary' => 'Kural motoru, iş akışları, zamanlanmış görevler ve webhook ile tekrar eden işleri otomatikleştirin.',
            'seo_title' => 'Otomasyon Modülü: Kural, İş Akışı ve Webhook',
            'body' => '<p>Otomasyon modülü, “şu olursa şunu yap” biçimindeki işleri kurallara dönüştürür. Kod yazmadan, tanımladığınız koşullar gerçekleştiğinde bildirim, görev ya da kayıt güncellemesi çalıştırabilirsiniz.</p><h2>Neler Yapabilirsiniz?</h2><ul><li>Koşula bağlı kurallar ve çok adımlı iş akışları kurmak</li><li>Görevleri belirli saat ve günlerde zamanlamak</li><li>Olayları webhook ile başka sistemlere iletmek</li></ul><p>Kural şablonları ile en sık kullanılan senaryolara hızlıca başlayabilirsiniz.</p>',
            'features' => [
                ['title' => 'Kural Motoru', 'text' => 'Koşul ve eylemlerden oluşan kurallarla işlemleri kendiliğinden yürütün.'],
                ['title' => 'İş Akışları', 'text' => 'Birden çok adımlı süreçleri sırayla ve onay noktalarıyla tanımlayın.'],
                ['title' => 'Zamanlanmış Görevler', 'text' => 'Rapor, hatırlatma ve kontrolleri belirlediğiniz zamanda çalıştırın.'],
                ['title' => 'Webhook', 'text' => 'Sistemdeki olayları dış uygulamalara anında iletin.'],
            ],
        ],
        'project' => [
            'slug' => 'proje-yonetimi',
            'headline' => 'Proje Yönetimi',
            'tagline' => 'Projeleri görev, zaman ve dosyalarıyla yönetin.',
            'summary' => 'Projeler, görevler, zaman kaydı, proje dosyaları ve Gantt görünümü tek modülde.',
            'seo_title' => 'Proje Yönetimi Modülü: Görev, Zaman ve Gantt',
            'body' => '<p>Proje modülü, müşteriye bağlı işleri görevlere böler ve her görevin süresini, sorumlusunu ve dosyalarını aynı yerde tutar. Gantt görünümü projenin takvim üzerindeki akışını gösterir.</p><h2>Neler Yapabilirsiniz?</h2><ul><li>Projeleri görevlere ve sorumlulara ayırmak</li><li>Çalışılan süreyi kaydedip projeye bağlamak</li><li>Proje dosyalarını ilgili görevle birlikte saklamak</li></ul><p>Projeler müşteri kayıtlarıyla bağlantılıdır; müşteri kartından projelerine ulaşılır.</p>',
            'features' => [
                ['title' => 'Projeler ve Görevler', 'text' => 'Projeyi görevlere bölün, sorumlu ve bitiş tarihi atayın.'],
                ['title' => 'Zaman Kaydı', 'text' => 'Çalışılan süreyi göreve işleyin, proje maliyetini izleyin.'],
                ['title' => 'Proje Dosyaları', 'text' => 'Belgeleri ve çizimleri ilgili projede ve görevde saklayın.'],
                ['title' => 'Gantt Görünümü', 'text' => 'Görevlerin takvimdeki sırasını ve bağımlılığını görsel olarak izleyin.'],
            ],
        ],
    ],
];

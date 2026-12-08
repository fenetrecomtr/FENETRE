<?php

/*
| Genel site tohum içeriği: ana sayfa, ERP, CRM ve hakkımızda sayfaları, sık sorulan sorular, ekran görüntüsü yazıları,
| yazar ve blog sınıflandırması. Yalnızca ilk kurulumda `CmsContentSeeder` tarafından yazılır; sonrasında içerik panelden düzenlenir.
| `[[sayfa]]` işaretleri sistem sayfalarının adresine, `:brand` marka adına (ayardan) çevrilir.
*/

return [
    'images' => [
        'home_overview' => 'Kontrol paneli ekranının şematik gösterimi',
        'erp_overview' => 'ERP satış listesi ve kontrol paneli ekranının şematik gösterimi',
        'crm_overview' => 'CRM müşteri kartı ekranının şematik gösterimi',
        'portals' => 'Müşteri ve iş ortağı portalı ana sayfasının şematik gösterimi',
        'reports' => 'Rapor ve grafik ekranının şematik gösterimi',
        'erp_sales' => 'Satış belgeleri listesinin şematik gösterimi',
        'erp_stock' => 'Stok hareketleri panosunun şematik gösterimi',
        'crm_activities' => 'Aktivite ve görev panosunun şematik gösterimi',
        'crm_portals' => 'İş ortağı portalı ana sayfasının şematik gösterimi',
    ],

    'home' => [
        'seo_title' => 'ERP ve CRM Yazılımı: Kendi Sunucunuzda Tek Platform',
        'summary' => 'Satış, stok, finans ve müşteri ilişkilerini tek platformda toplayın. Kendi sunucunuza kurulan, 5 dilli ve çoklu para birimli ERP ve CRM yazılımı.',
        'hero' => [
            'badge' => 'Kendi Sunucunuzda Çalışan ERP ve CRM',
            'title' => 'Tüm İşletmenizi Tek Platformdan Yönetin',
            'subtitle' => 'Satış, stok, finans, müşteri ilişkileri ve iş ortakları aynı yerde. Yazılımı kendi sunucunuza kurar, verinizin kontrolünü elinizde tutarsınız.',
            'primary' => 'Fiyatları İnceleyin',
            'secondary' => 'Bize Ulaşın',
            'image_alt' => 'Kontrol paneli ekranının şematik gösterimi',
        ],
        'stats' => [
            'title' => 'Rakamlarla Platform',
            'items' => [
                ['value' => '5', 'label' => 'Ayrı Portal'],
                ['value' => '5', 'label' => 'Arayüz Dili'],
                ['value' => '4', 'label' => 'Para Birimi'],
            ],
        ],
        'features' => [
            'title' => 'İşletmenizin İhtiyaç Duyduğu Her Şey',
            'intro' => 'Günlük işlerin çoğu aynı çekirdekte çalışır; ayrı araçlar arasında veri taşımanız gerekmez.',
            'items' => [
                ['title' => 'Müşteri ve İş Ortağı Yönetimi', 'text' => 'Müşteriler, iş ortakları ve tedarikçiler tek kayıt defterinde durur; kişiler, görüşmeler ve görevler kaydın üzerinde toplanır.'],
                ['title' => 'Satıştan Tahsilata', 'text' => 'Teklif, sipariş, irsaliye, fatura ve ödeme aynı zincirde ilerler; her belge numaralandırılır ve geçmişi saklanır.'],
                ['title' => 'Stok ve Depo', 'text' => 'Depolar, partiler, sayımlar, transferler ve rezervasyonlar tek yerde; stok hareketi silinmez, düzeltme yeni kayıtla yapılır.'],
                ['title' => 'Her Paydaş İçin Portal', 'text' => 'Müşteriniz, iş ortağınız, tedarikçiniz ve saha ekibiniz kendi girişine ve yalnızca kendi verisine sahip olur.'],
                ['title' => 'Çoklu Dil ve Para Birimi', 'text' => 'Arayüz Türkçe, İngilizce, Almanca, Fransızca ve Felemenkçe; fiyatlandırma Türk lirası, dolar, euro ve sterlin ile yapılır.'],
                ['title' => 'Güvenlik ve İzlenebilirlik', 'text' => 'Rol bazlı yetki, iki adımlı doğrulama ve işlem kayıtlarıyla kimin neyi ne zaman yaptığı görünür.'],
            ],
        ],
        'steps' => [
            'title' => 'Nasıl Çalışır?',
            'items' => [
                ['title' => 'Planı ve Modülleri Seçin', 'text' => 'İhtiyacınıza uygun planı belirleyin; üretim, muhasebe, insan kaynakları gibi modülleri dilediğiniz zaman ekleyin.'],
                ['title' => 'Kendi Sunucunuza Kurun', 'text' => 'Paketi hosting alanınıza yükleyin; kurulum sihirbazı veritabanı, yönetici ve dil adımlarında size yol gösterir.'],
                ['title' => 'Lisansı Etkinleştirin', 'text' => 'Lisans anahtarı alan adınıza bağlanır ve satın aldığınız modüller otomatik olarak açılır.'],
                ['title' => 'Çalışın ve Güncel Kalın', 'text' => 'Yeni sürümler yönetim panelinden tek tıkla yüklenir; güncelleme öncesinde yedek alınır, sorun çıkarsa işlem geri alınır.'],
            ],
        ],
        'split_a' => [
            'title' => 'Her Paydaş İçin Ayrı Giriş',
            'text' => 'Yönetici, iş ortağı, müşteri, tedarikçi ve saha personeli aynı kod tabanında çalışır ama birbirinin verisini görmez. Her portalın kendi giriş ekranı ve markası vardır.',
            'bullets' => [
                'İş ortağı kendi müşterilerini ve alt iş ortaklarını yönetir',
                'Müşteri siparişlerini, faturalarını ve servis kayıtlarını izler',
                'Saha ekibi görev ve ziyaretlerini telefondan takip eder',
            ],
            'cta' => 'CRM’i İnceleyin',
        ],
        'split_b' => [
            'title' => 'Raporlar ve Anlık Arama',
            'text' => 'Kontrol paneli işin durumunu bir bakışta gösterir. Ayrıntıya inmek gerektiğinde filtreler, dışa aktarma ve genel arama devreye girer.',
            'bullets' => [
                'Her listede çok koşullu filtreleme ve kayıtlı filtreler',
                'Uzun süren raporlar arka planda hazırlanır',
                'Ctrl+K ya da Cmd+K ile tüm kayıtlarda anlık arama',
            ],
            'cta' => 'ERP’yi İnceleyin',
        ],
        'gallery' => ['title' => 'Platformdan Görünümler'],
        'modules' => [
            'title' => 'İhtiyaç Duydukça Eklenen Modüller',
            'intro' => 'Çekirdek özellikler her lisansa dahildir. Üretim, muhasebe, insan kaynakları gibi alanları ayrı modüllerle açarsınız; kapatılan modülün verisi silinmez.',
        ],
        'posts' => ['title' => 'Blogdan Son Yazılar'],
        'faq' => [
            'title' => 'Sık Sorulan Sorular',
            'intro' => 'Kurulum, lisans ve günlük kullanım hakkında en çok sorulanlar.',
        ],
        'cta' => [
            'title' => 'Kendi Sunucunuzda Denemeye Hazır Mısınız?',
            'text' => 'İhtiyaçlarınızı anlatın; size uygun planı ve kurulum adımlarını birlikte belirleyelim.',
            'primary' => 'Bize Ulaşın',
            'secondary' => 'Fiyatları İnceleyin',
        ],
    ],

    'erp' => [
        'seo_title' => 'ERP Yazılımı: Satış, Stok ve Finans Tek Yerde',
        'summary' => 'Teklif, sipariş, fatura, stok ve finans temelini tek ERP’de yönetin. Belgeleri numaralı, kayıtları değişmez, verileri sizin sunucunuzda.',
        'hero' => [
            'badge' => 'ERP',
            'title' => 'İşin Omurgası: Satış, Stok ve Finans',
            'subtitle' => 'Belgeleriniz düzenli, kayıtlarınız değişmez, verileriniz kendi sunucunuzda. Günlük operasyonu tek ekrandan yürütün.',
            'primary' => 'Fiyatları İnceleyin',
            'secondary' => 'Bize Ulaşın',
        ],
        'intro' => [
            'eyebrow' => 'Neden Bu ERP?',
            'title' => 'Belgeler Düzenli, Kayıtlar Değişmez',
            'text' => 'Her belge taslaktan işlenmeye kadar tanımlı adımlardan geçer. İşlenen belge değiştirilmez; düzeltme iptal ve ters kayıtla yapılır, böylece geçmiş her zaman denetlenebilir kalır.',
        ],
        'features' => [
            'title' => 'ERP’nin Kapsadığı Alanlar',
            'intro' => 'Çekirdek paketle gelen alanlar; ek modüller bunların üzerine eklenir.',
            'items' => [
                ['title' => 'Satış Belgeleri', 'text' => 'Teklif, sipariş, irsaliye, fatura ve iadeler; onay akışları ve boşluksuz belge numaraları.'],
                ['title' => 'Satın Alma', 'text' => 'Tedarikçi siparişleri, mal kabul ve satın alma iadeleri stokla birlikte ilerler.'],
                ['title' => 'Stok ve Depo', 'text' => 'Çoklu depo, parti ve birim yönetimi, sayım, transfer ve rezervasyon.'],
                ['title' => 'Ürün Kataloğu', 'text' => 'Ürünler, varyantlar ve ölçü birimleri tek katalogda; fiyat kuralları iş ortağına göre ayrışabilir.'],
                ['title' => 'Finans Temeli', 'text' => 'Kasa ve banka hareketleri, KDV, cari hesaplar; bakiye hep hareketlerden hesaplanır.'],
                ['title' => 'Raporlar', 'text' => 'Hazır raporlar, filtreler ve dışa aktarma; uzun raporlar arka planda hazırlanır.'],
                ['title' => 'Onay ve Bildirim', 'text' => 'Onay bekleyen işler ilgili kişiye düşer; bildirimler uygulama içinde ve e-postayla gelir.'],
                ['title' => 'Anlık Arama', 'text' => 'Ctrl+K ya da Cmd+K ile müşteri, belge ve ürünleri tek kutudan bulun.'],
            ],
        ],
        'split_a' => [
            'title' => 'Tekliften Tahsilata Tek Zincir',
            'text' => 'Satış belgeleri birbirinden türer: teklif siparişe, sipariş irsaliyeye, irsaliye faturaya dönüşür. Aynı bilgiyi tekrar yazmazsınız.',
            'bullets' => [
                'Her belge türü için ayrı numara serisi',
                'Onay gerektiren belgeler yetkili kişiye düşer',
                'İşlenen belge değişmez, iptal ters kayıtla yapılır',
                'Tahsilat hatırlatmaları ve ödeme bağlantıları',
            ],
            'cta' => 'Fiyatları İnceleyin',
        ],
        'split_b' => [
            'title' => 'Stok Hareketleri Her Zaman İzlenebilir',
            'text' => 'Stok bir kolondaki sayı değil, hareketlerin toplamıdır. Bu yüzden her adet nereden geldiğini ve nereye gittiğini gösterebilir.',
            'bullets' => [
                'Depo, parti ve seri bazında takip',
                'Sayım farkları ayrı hareketle düzeltilir',
                'Depolar arası transfer ve rezervasyon',
                'Minimum stok uyarıları',
            ],
            'cta' => 'Modülleri Görün',
        ],
        'steps' => [
            'title' => 'Satış Zinciri',
            'items' => [
                ['title' => 'Teklif', 'text' => 'Müşteriye fiyat, vade ve geçerlilik süresiyle teklif hazırlanır.'],
                ['title' => 'Sipariş', 'text' => 'Onaylanan teklif tek tıkla siparişe dönüşür; stok rezerve edilir.'],
                ['title' => 'İrsaliye', 'text' => 'Sevkiyat irsaliyeyle kaydedilir ve stoktan düşer.'],
                ['title' => 'Fatura', 'text' => 'İrsaliyeden fatura oluşur; vergi ve para birimi belgeye işlenir.'],
                ['title' => 'Ödeme', 'text' => 'Tahsilat faturayla eşleşir; cari bakiye hareketlerden hesaplanır.'],
            ],
        ],
        'gallery' => ['title' => 'ERP Ekranlarından Örnekler'],
        'callout' => [
            'title' => 'Kendi Sunucunuzda Çalışır',
            'body' => 'ERP, hosting alanınıza kurulur ve verileriniz sizde kalır. Lisans anahtarı yalnızca etkinleştirme ve güncelleme için lisans sunucusuyla konuşur; sunucuya ulaşılamazsa son doğrulamayla belirli bir süre çalışmaya devam eder.',
        ],
        'cta' => [
            'title' => 'ERP’yi Kendi İşinize Göre Değerlendirin',
            'text' => 'Süreçlerinizi anlatın; hangi plan ve modüllerin işinize yarayacağını birlikte görelim.',
            'primary' => 'Bize Ulaşın',
            'secondary' => 'Fiyatları İnceleyin',
        ],
    ],

    'crm' => [
        'seo_title' => 'CRM Yazılımı: Müşteri, İş Ortağı ve Destek',
        'summary' => 'Müşteri kartı, görüşme geçmişi, görevler, iş ortağı portalı ve destek talepleri tek CRM’de. Satış ve finansla aynı kayıt üzerinde çalışır.',
        'hero' => [
            'badge' => 'CRM',
            'title' => 'Müşterilerinizi Tek Kayıtta Tanıyın',
            'subtitle' => 'Kim, ne zaman, ne konuştu; hangi teklif açık, hangi ödeme bekliyor? Cevaplar müşteri kartında, satış ve finansla aynı kayıtta durur.',
            'primary' => 'Fiyatları İnceleyin',
            'secondary' => 'Bize Ulaşın',
        ],
        'intro' => [
            'eyebrow' => 'Tek Kaynak',
            'title' => 'CRM ve ERP Aynı Müşteriyi Kullanır',
            'text' => 'Müşteri bilgisi bir kez girilir. Teklif hazırlayan, fatura kesen ve destek talebine bakan herkes aynı güncel kaydı görür.',
        ],
        'features' => [
            'title' => 'CRM’in Kapsadığı Alanlar',
            'intro' => 'Müşteri ilişkisinin günlük işleri için gereken araçlar çekirdek pakette gelir.',
            'items' => [
                ['title' => 'Müşteri Kartı', 'text' => 'Bakiye, açık belgeler, görüşmeler ve notlar tek kartta toplanır.'],
                ['title' => 'Kişiler ve Adresler', 'text' => 'Bir müşterinin birden çok kişisi, adresi ve iletişim kanalı olabilir.'],
                ['title' => 'Aktiviteler ve Görevler', 'text' => 'Görüşme, arama ve ziyaretleri kaydedin; takip işlerini sorumlularına görev olarak atayın.'],
                ['title' => 'İş Ortağı Yönetimi', 'text' => 'İş ortakları ve alt iş ortakları kendi müşterilerini ayrı bir portaldan yönetir.'],
                ['title' => 'Destek Talepleri', 'text' => 'Müşteri taleplerini kuyruklarda toplayın, sorumluya atayın, çözüm sürelerini izleyin.'],
                ['title' => 'İletişim Araçları', 'text' => 'E-posta ve SMS gönderimi, şablonlar ve kampanyalar müşteri kaydından yönetilir.'],
            ],
        ],
        'split_a' => [
            'title' => 'Görüşmeden Göreve: Hiçbir Şey Kaybolmaz',
            'text' => 'Her etkileşim müşteri kartına kaydolur. Takip gerektiren iş görev olarak atanır ve sorumlu kişinin listesine düşer.',
            'bullets' => [
                'Aktivite geçmişi zaman çizelgesinde',
                'Görevler ve takvim aynı yerde',
                'Kayıtlarda yinelenen müşteri uyarısı',
                'Her müşteri için sorumlu atama',
            ],
            'cta' => 'ERP’yi İnceleyin',
        ],
        'split_b' => [
            'title' => 'Müşteri ve İş Ortağı Portalları',
            'text' => 'Müşterileriniz siparişlerini, faturalarını ve servis kayıtlarını kendi girişlerinden görür. İş ortakları ise kendi müşterilerini ve alt iş ortaklarını yönetir.',
            'bullets' => [
                'Telefon ya da e-posta ile giriş',
                'Her portalın kendi markası ve giriş ekranı',
                'Başka portalın verisine erişim yok',
                'İş ortağına özel fiyat ve indirim kuralları',
            ],
            'cta' => 'Modülleri Görün',
        ],
        'gallery' => ['title' => 'CRM Ekranlarından Örnekler'],
        'callout' => [
            'title' => 'Ölçü Talebinden Siparişe',
            'body' => 'Ölçü Talepleri modülüyle iş ortağı sahada ölçüyü alır ve talebi sisteme girer; talep teklif taslağına, onaydan sonra siparişe dönüşür.',
        ],
        'cta' => [
            'title' => 'Müşteri İlişkilerinizi Düzene Sokun',
            'text' => 'Mevcut müşteri listenizi ve çalışma biçiminizi anlatın; geçişi nasıl yapacağımızı birlikte planlayalım.',
            'primary' => 'Bize Ulaşın',
            'secondary' => 'Fiyatları İnceleyin',
        ],
    ],

    'about' => [
        'seo_title' => 'Hakkımızda: Kendi Sunucunuzda ERP ve CRM',
        'summary' => 'İşletmelere kendi sunucularında çalışan, lisanslı ve düzenli güncellenen ERP ve CRM yazılımı geliştiriyoruz. İlkelerimizi ve yaklaşımımızı tanıyın.',
        'story' => [
            'body' => '<p>:brand, işletmelerin satış, stok, finans ve müşteri ilişkilerini tek yerden yönetebilmesi için geliştirilen bir ERP ve CRM yazılımıdır. Ürünü bulut aboneliği olarak değil, lisanslı ve kendi sunucunuza kurulan bir uygulama olarak sunuyoruz.</p><h2>Neden Kendi Sunucunuzda?</h2><p>Birçok işletme için müşteri ve finans verisi en değerli varlıktır. Yazılımı kendi hosting alanınıza kurduğunuzda verinin nerede durduğunu, kimin eriştiğini ve ne zaman yedeklendiğini siz belirlersiniz. Lisans sunucusu yalnızca anahtarın geçerliliğini ve güncellemeleri doğrulamak için devreye girer.</p><h2>Nasıl Çalışırız?</h2><p>Ürünü bir çekirdek ve ayrı lisanslanan modüller olarak tasarladık. Küçük başlayıp ihtiyaç büyüdükçe üretim, muhasebe ya da insan kaynakları gibi alanları eklersiniz. Arayüz beş dilde yayınlanır; her çeviriyi, o dili ana dili olarak konuşan birine doğal gelecek biçimde yazar ve denetleriz.</p><p>Fiyatları, kapsamı ve kurulum adımlarını <a href="[[pricing]]">fiyatlandırma sayfasında</a> açıkça paylaşıyoruz. Sorularınız için <a href="[[contact]]">bize yazabilirsiniz</a>.</p>',
        ],
        'principles' => [
            'title' => 'Çalışma İlkelerimiz',
            'items' => [
                ['title' => 'Verinin Sahibi Sizsiniz', 'text' => 'Veriniz sizin sunucunuzda durur; dışa aktarma ve yedekleme sizin kontrolünüzdedir.'],
                ['title' => 'Her Dilde Doğal Metin', 'text' => 'Türkçe, İngilizce, Almanca, Fransızca ve Felemenkçe metinler çeviri kokmayacak şekilde yazılır.'],
                ['title' => 'Şeffaf Lisanslama', 'text' => 'Hangi modülün lisansa dahil olduğu ve neye ne kadar ödediğiniz baştan açıktır.'],
                ['title' => 'Güvenli Güncelleme', 'text' => 'Her güncellemeden önce yedek alınır, doğrulama başarısızsa önceki sürüme dönülür.'],
            ],
        ],
        'cta' => [
            'title' => 'Birlikte Çalışalım',
            'text' => 'Süreçlerinizi ve beklentilerinizi paylaşın; size uygun kurulumu birlikte netleştirelim.',
            'primary' => 'Bize Ulaşın',
            'secondary' => 'Fiyatları İnceleyin',
        ],
    ],

    'faq' => [
        'group_name' => 'Genel Sorular',
        'items' => [
            [
                'question' => 'Yazılım nasıl kurulur?',
                'answer' => '<p>Paketi hosting alanınıza yükler ve tarayıcıdan kurulum sihirbazını açarsınız. Sihirbaz sistem gereksinimlerini kontrol eder, veritabanı, yönetici hesabı ve dil seçimlerini adım adım sorar. Komut satırı bilgisi gerekmez.</p>',
            ],
            [
                'question' => 'Verilerim nerede saklanır?',
                'answer' => '<p>Veriler kendi sunucunuzdaki veritabanında ve dosya alanında saklanır. Lisans sunucusuyla yalnızca lisans anahtarı, alan adı ve sürüm bilgisi paylaşılır.</p>',
            ],
            [
                'question' => 'Lisans nasıl çalışır?',
                'answer' => '<p>Lisans anahtarı ilk etkinleştirmede alan adınıza bağlanır. Yazılım lisansı düzenli olarak doğrular ve sonucu saklar; lisans sunucusuna geçici olarak ulaşılamazsa son doğrulamayla çalışmaya devam eder.</p>',
            ],
            [
                'question' => 'Güncellemeler nasıl yapılır?',
                'answer' => '<p>Yönetim panelindeki güncelleme sayfası yeni sürümü gösterir. Tek tıkla başlatılan işlem önce yedek alır, imzalı paketi doğrular, dosyaları ve veritabanını günceller ve sağlık kontrolü yapar. Kontrol başarısız olursa önceki sürüme dönülür.</p>',
            ],
            [
                'question' => 'Modülleri sonradan ekleyebilir miyim?',
                'answer' => '<p>Evet. Çekirdek özellikler her lisansa dahildir; üretim, muhasebe, insan kaynakları gibi modüller ayrıca lisanslanır ve istediğiniz zaman eklenir. Bir modülü kapattığınızda verisi silinmez, modül yeniden açıldığında kaldığınız yerden devam eder.</p>',
            ],
            [
                'question' => 'Hangi dilleri ve para birimlerini destekliyor?',
                'answer' => '<p>Arayüz Türkçe, İngilizce, Almanca, Fransızca ve Felemenkçe olarak kullanılabilir; her kullanıcı dilini profilinden seçer. Belgeler Türk lirası, dolar, euro ve sterlin ile düzenlenebilir.</p>',
            ],
            [
                'question' => 'Müşterilerim ve iş ortaklarım sisteme girebilir mi?',
                'answer' => '<p>Evet. Müşteri, iş ortağı, tedarikçi ve saha personeli için ayrı portallar vardır. Her portalın kendi giriş ekranı bulunur ve kullanıcılar yalnızca kendi verilerini görür.</p>',
            ],
            [
                'question' => 'Telefonda ve tablette kullanabilir miyim?',
                'answer' => '<p>Evet. Uygulama tarayıcıda çalışır ve telefona, tablete ya da bilgisayara uygulama gibi kurulabilir. Ayrı bir mağaza uygulaması indirmeniz gerekmez.</p>',
            ],
            [
                'question' => 'Fatura ve diğer belgeler silinebilir mi?',
                'answer' => '<p>İşlenmiş finansal belgeler silinmez ve değiştirilmez. Hata düzeltmek için belge iptal edilir ve ters kayıt oluşturulur; böylece geçmiş denetlenebilir kalır.</p>',
            ],
            [
                'question' => 'Teknik destek nasıl alırım?',
                'answer' => '<p>Müşteri alanınızdan destek talebi açabilir ya da <a href="[[contact]]">iletişim sayfasından</a> bize yazabilirsiniz. Talepler kuyrukta izlenir ve size e-postayla geri dönülür.</p>',
            ],
        ],
    ],

    'screens' => [
        'erp_dashboard' => ['caption' => 'Satış ve stok özetini gösteren kontrol paneli', 'alt' => 'Kart ve grafiklerden oluşan kontrol panelinin şematik gösterimi'],
        'erp_sales' => ['caption' => 'Durum ve tutarlarıyla satış belgeleri listesi', 'alt' => 'Satır satır belge listesinin şematik gösterimi'],
        'erp_stock' => ['caption' => 'Stok hareketleri ve depo durumu panosu', 'alt' => 'Sütunlara ayrılmış stok panosunun şematik gösterimi'],
        'crm_customers' => ['caption' => 'Bakiye ve görüşmeleri bir arada gösteren müşteri kartı', 'alt' => 'Müşteri kartı ekranının şematik gösterimi'],
        'crm_activities' => ['caption' => 'Aktiviteler ve görevler panosu', 'alt' => 'Sütunlara ayrılmış görev panosunun şematik gösterimi'],
        'general_overview' => ['caption' => 'Günlük işlerin özetlendiği kontrol paneli', 'alt' => 'Kontrol paneli ekranının şematik gösterimi'],
        'general_portals' => ['caption' => 'Müşteri ve iş ortağı portalının ana sayfası', 'alt' => 'Portal ana sayfasının şematik gösterimi'],
        'general_reports' => ['caption' => 'Grafikli rapor ekranı', 'alt' => 'Grafik ve çubuklardan oluşan rapor ekranının şematik gösterimi'],
    ],

    'author' => [
        'job_title' => 'Ürün ve Mühendislik Ekibi',
        'bio' => 'Ürünü geliştiren ekip; ERP ve CRM uygulamalarına, lisanslamaya ve güncelleme süreçlerine dair deneyimlerini yazıyor.',
    ],

    'categories' => [
        'erp_crm' => ['name' => 'ERP ve CRM', 'slug' => 'erp-ve-crm', 'description' => 'ERP ve CRM yazılımlarının nasıl seçildiği, kurulduğu ve kullanıldığı üzerine yazılar.'],
        'licensing' => ['name' => 'Lisanslama ve Güncelleme', 'slug' => 'lisanslama-ve-guncelleme', 'description' => 'Kendi sunucunuzda çalışan yazılımlarda lisans, alan adı bağlama ve güvenli güncelleme.'],
        'tips' => ['name' => 'İpuçları', 'slug' => 'ipuclari', 'description' => 'Günlük işleri kolaylaştıran pratik öneriler ve kontrol listeleri.'],
    ],

    'tags' => [
        'erp' => ['name' => 'ERP', 'slug' => 'erp'],
        'crm' => ['name' => 'CRM', 'slug' => 'crm'],
        'licensing' => ['name' => 'Lisanslama', 'slug' => 'lisanslama'],
        'updates' => ['name' => 'Güncelleme', 'slug' => 'guncelleme'],
        'currency' => ['name' => 'Para Birimi', 'slug' => 'para-birimi'],
        'portals' => ['name' => 'Portallar', 'slug' => 'portallar'],
        'migration' => ['name' => 'Geçiş', 'slug' => 'gecis'],
    ],
];

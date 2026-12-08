<?php

/*
| Blog tohum içeriği: ERP ve CRM yazılımı, lisanslama, güncelleme ve pratik ipuçları üzerine altı yazı.
| `CmsBlogSeeder` ilk kurulumda bir kez yazar; sonrasında yazılar panelden düzenlenir.
| `[[sayfa]]` işaretleri sistem sayfalarının adresine çevrilir.
*/

return [
    'posts' => [
        'erp_and_crm' => [
            'headline' => 'ERP ve CRM Aynı Platformda Olduğunda Ne Değişir?',
            'slug' => 'erp-ve-crm-ayni-platformda',
            'excerpt' => 'ERP ve CRM’i ayrı araçlarda tutmanın gizli maliyetini ve ikisini tek platformda birleştirmenin pratik faydalarını anlatıyoruz.',
            'body' => '<p>Birçok işletme müşteri kayıtlarını bir araçta, sipariş ve faturalarını başka bir araçta tutar. İlk aylarda bu düzen sorun çıkarmaz; ancak kayıt sayısı arttıkça aynı müşteri üç yerde, üç farklı biçimde görünmeye başlar.</p><h2>İki Ayrı Araçta Tekrarlayan Sorunlar</h2><ul><li>Aynı müşterinin adresi ve vergi bilgisi farklı yerlerde farklı yazılır.</li><li>Satış ekibi ödeme gecikmesini, tahsilat ekibi de açık teklifi göremez.</li><li>Raporlar için veriler elle birleştirilir ve her birleştirme yeni bir hata kaynağıdır.</li></ul><h2>Tek Platformun Sağladıkları</h2><p>CRM tarafı müşteriyi, kişileri ve görüşme geçmişini; ERP tarafı teklif, sipariş, stok ve faturayı yönetir. İkisi aynı müşteri kaydını kullandığında teklif hazırlayan kişi müşterinin açık bakiyesini, tahsilat yapan kişi de son görüşmeyi aynı ekranda görür.</p><h2>Geçiş Yaparken Dikkat Edilecekler</h2><p>Önce müşteri ve ürün kayıtlarını temizleyin, sonra açık belgeleri taşıyın. Hangi alanın neleri kapsadığını <a href="[[erp]]">ERP</a> ve <a href="[[crm]]">CRM</a> sayfalarında görebilirsiniz.</p>',
            'callout_title' => 'Küçük Başlayın',
            'callout_text' => 'Önce müşteriler ve satış belgeleriyle başlayın; stok ve finansı bir sonraki adımda açın. Ekip yeni düzene bu şekilde daha rahat alışır.',
        ],
        'self_hosted_licensing' => [
            'headline' => 'Kendi Sunucunuzda Çalışan Yazılımda Lisanslama: Anahtar, Alan Adı ve Ek Süre',
            'slug' => 'kendi-sunucunuzda-lisanslama',
            'excerpt' => 'Kendi sunucunuza kurduğunuz yazılımda lisansın nasıl çalıştığını ve lisans sunucusuyla nelerin paylaşıldığını anlatıyoruz.',
            'body' => '<p>Yazılım kendi sunucunuzda çalışsa da üreticinin lisansın geçerli olduğunu bilmesi gerekir. Bunu lisans anahtarı sağlar ve birkaç basit adımda işler.</p><h2>Etkinleştirme ve Alan Adı Bağlama</h2><p>Kurulum sırasında lisans anahtarını girersiniz. Yazılım anahtarı ve alan adınızı lisans sunucusuna gönderir; sunucu bilgileri doğrular ve anahtarı o alan adına bağlar. Aynı anahtar başka bir alan adında etkinleşmez.</p><h2>Düzenli Kontrol ve Ek Süre</h2><p>Etkinleştirmeden sonra yazılım lisansı belirli aralıklarla kontrol eder ve sonucu saklar; lisansınızın hangi modülleri kapsadığı da bu sonuçta yer alır. Lisans sunucusuna bir süre ulaşılamazsa yazılım son başarılı kontrolle çalışmaya devam eder. Ek süre dolduktan sonra lisanslı modüller kilitlenir, çekirdek çalışmayı sürdürür.</p><h2>Nelerin Paylaşıldığı</h2><ul><li>Lisans anahtarı ve alan adı</li><li>Kurulu sürüm numarası</li></ul><p>Müşteri kayıtları, faturalar ve diğer ticari veriler bu alışverişin parçası değildir; sunucunuzda kalır.</p><h2>Pratik Öneriler</h2><p>Etkinleştirmeden önce kalıcı bir alan adı seçin, yenisine geçecekseniz bağlamanın değiştirilebilmesi için önceden üreticiye haber verin. Her planın neleri içerdiğini <a href="[[pricing]]">fiyatlandırma sayfasında</a> bulabilirsiniz.</p>',
            'callout_title' => 'Alan Adı Değişikliğini Önceden Planlayın',
            'callout_text' => 'Yeni bir alan adına ya da deneme kopyasına geçmek için üretici tarafında lisans değişikliği gerekir. Taşıma sonrası değil, öncesinde sorun.',
        ],
        'safe_updates' => [
            'headline' => 'Tek Tıkla Güncelleme, Korkusuz: Güvenli Bir Güncelleme Neleri İçerir?',
            'slug' => 'tek-tikla-guvenli-guncelleme',
            'excerpt' => 'Tek tıkla güncelleme, arkasındaki güvenlik ağı kadar değerlidir. Güvenilir bir güncelleme sürecinin atması gereken adımlar şunlardır.',
            'body' => '<p>“Güncelleme”, işletme sahiplerinin en çok çekindiği sözcüktür; çünkü başarısız bir güncelleme tüm şirketi durdurabilir. Güvenli bir süreç bu düğmeyi sıradan hâle getirir. Bunu sağlayan adımlar şöyle.</p><h2>Güncellemeden Önce</h2><ul><li>Veritabanı ve dosyaların tam yedeği; yedeğin doğrulanabilmesi için sağlama değeriyle birlikte</li><li>Bakım modu; böylece kimse işlemin ortasında veri yazmaz</li></ul><h2>Güncelleme Sırasında</h2><ul><li>Paketi indirip herhangi bir dosyaya dokunmadan önce imzasını doğrulamak</li><li>Ayar ve yüklenen dosyaları korumak, böylece asla ezilmezler</li><li>Veritabanı değişikliklerini uygulamak ve önbellekleri temizlemek</li></ul><h2>Güncellemeden Sonra</h2><p>Sağlık kontrolü, uygulamanın açıldığını ve veritabanının yanıt verdiğini doğrular. Kontrol başarısız olursa süreç sizi yarım güncellenmiş bir sistemle bırakmaz, önceki sürümü geri yükler.</p><h2>Sizin Ekleyebilecekleriniz</h2><p>Güvenli bir süreç olsa bile güncellemeyi mesai dışında yapın, en az bir eski yedeği saklayın ve önce sürüm notlarını okuyun. Deneme kopyanız varsa güncellemeyi önce orada deneyin.</p>',
            'callout_title' => 'Eski Bir Yedeği Saklayın',
            'callout_text' => 'Otomatik yedekler bir güvenlik ağıdır, arşiv değildir. Her büyük sürümden önce yakın tarihli bir yedeği farklı bir konuma kopyalayın.',
        ],
        'multi_currency' => [
            'headline' => 'Lira, Dolar, Euro ve Sterlinle Fiyatlandırırken Marj Kaybetmemek',
            'slug' => 'coklu-para-biriminde-marj-kaybetmemek',
            'excerpt' => 'Birden fazla para biriminde satış yaparken ve kurlar her gün değişirken fiyatları ve belgeleri tutarlı tutmanın yolları.',
            'body' => '<p>Birden fazla para biriminde satış yapmak, teklif ile tahsilat arasında kur değişene kadar kolaydır. Birkaç alışkanlık bunu kontrol altında tutar.</p><h2>Kuru Belgeye Yazın</h2><p>Bir belge kendi para birimini, o gün kullanılan kuru ve çevrilmiş tutarı saklamalıdır. Kur yalnızca sonradan sorgulanırsa, kur her değiştiğinde eski faturalar da değişir ve defterleriniz kestiğiniz belgelerle uyuşmaz.</p><h2>Kurları Sık Güncelleyin</h2><p>Haftada bir güncellenen kur, oynak para birimleri için fazla yavaştır. Merkez bankası gibi güvenilir bir kaynaktan saatlik güncelleme pratik bir orta yoldur.</p><h2>Güvenlik Payı Ekleyin</h2><p>Çekilen kura eklenen küçük bir yüzde, yayımlanan kur ile bankanızın gerçekte uyguladığı kur arasındaki farktan sizi korur. Bu payı para birimi bazında belirleyin; çünkü fark her çiftte aynı değildir.</p><h2>Ani Hareketlerde Uyarı Alın</h2><p>Sert bir sıçrama, fiyat listenize ulaşmadan dikkat gerektirir. Bir kur eşik değerin ötesinde saptığında gelen uyarı size tepki vermek için zaman kazandırır.</p><p>Platform bu fikirleri içinde taşıyarak Türk lirası, dolar, euro ve sterlini destekler; geniş kapsam için <a href="[[erp]]">ERP sayfasına</a> bakabilirsiniz.</p>',
            'callout_title' => 'Eski Belgeleri Asla Yeniden Hesaplamayın',
            'callout_text' => 'İşlenmiş bir fatura kendi gününün kurunu korur. Düzeltmeler yeni kur uygulanarak değil, iptal ve ters kayıtla yapılır.',
        ],
        'spreadsheet_migration' => [
            'headline' => 'Tablolardan ERP’ye Geçiş İçin Kontrol Listesi',
            'slug' => 'tablolardan-erpye-gecis-kontrol-listesi',
            'excerpt' => 'İşi bir hafta durdurmadan elektronik tabloları ERP ile değiştirmek için adım adım bir kontrol listesi.',
            'body' => '<p>Elektronik tablolar iyi bir başlangıçtır, ancak sipariş, stok ve faturalar için kalıcı bir yuva değildir. Geçişi net adımları olan bir proje olarak ele aldığınızda çok daha kolaylaşır.</p><h2>1. Kaynaklarınızı Listeleyin</h2><p>Her tabloyu, sahibini ve neyi beslediğini yazın. Çoğu işletme unuttuğu dosyalar bulur.</p><h2>2. Ana Veriyi Temizleyin</h2><p>Yinelenen müşterileri birleştirin, ürün adlarını düzeltin ve her ürün için tek bir ölçü birimi belirleyin. İlk günde temiz veri, her türlü aktarım aracından daha değerlidir.</p><h2>3. Numaralandırma ve Açılış Bakiyelerini Belirleyin</h2><p>Belge numarası biçimini seçin; açılış stoğu ve müşteri bakiyelerinin hangi tarihten alınacağında uzlaşın.</p><h2>4. Pilot Çalışma Yapın</h2><p>Bir ürün grubu ya da tek bir ekip seçip iki hafta yeni sistemde çalışın. İnsanları şaşırtan noktaları toplayın.</p><h2>5. Paralel Çalışın, Sonra Geçin</h2><p>Sonuçları karşılaştırırken eski dosyaları yalnızca okunur tutun, ardından net bir geçiş tarihi belirleyip herkese duyurun.</p><h2>6. Eğitimi Erken Verin</h2><p>Rol bazlı kısa oturumlar, herkes için tek uzun oturumdan daha iyi sonuç verir.</p><p>Kendi durumunuzu konuşmak isterseniz <a href="[[contact]]">bizimle iletişime geçebilirsiniz</a>.</p>',
            'callout_title' => 'Her Şeyi Aktarmayın',
            'callout_text' => 'On yıllık geçmişi değil, açık belgeleri ve güncel bakiyeleri taşıyın. Eski dosyaları arşiv olarak saklayın.',
        ],
        'business_portals' => [
            'headline' => 'Müşteri, İş Ortağı ve Tedarikçi Neden Kendi Girişine Sahip Olmalı?',
            'slug' => 'paydaslar-neden-kendi-girisine-sahip-olmali',
            'excerpt' => 'Ayrı portallar telefon ve e-posta trafiğini azaltır, her tarafı kendisine ait olmayan veriden uzak tutar.',
            'body' => '<p>Günlük soruların çoğu aynıdır: siparişim nerede, faturanın kopyasını alabilir miyim, talebimin durumu ne? Portal, insanların bunları kendilerinin yanıtlamasını sağlar.</p><h2>Kim Neye İhtiyaç Duyar?</h2><ul><li>Müşteriler siparişlerini, faturalarını ve servis kayıtlarını izler.</li><li>İş ortakları kendi müşterilerini ve alt iş ortaklarını yönetir, kendi fiyat kurallarını görür.</li><li>Tedarikçiler satın alma siparişlerini ve teslimat bilgilerini görür.</li><li>Saha personeli görev ve ziyaretlerini telefondan izler.</li></ul><h2>Ayrı Girişin Önemi</h2><p>Gizli menülerle dolu tek ortak ekranı güvenceye almak zordur. Her grup için kendi giriş ekranı olan ayrı bir portal, sınırı netleştirir: müşteri iş ortağının verisine hiçbir zaman ulaşamaz, çünkü o veri onun portalının parçası değildir.</p><h2>Nasıl Başlanır?</h2><p>Size en çok soru gönderen grupla, genellikle müşterilerle başlayın. Kimseyi davet etmeden önce yetkileri bir deneme hesabıyla kontrol edin. <a href="[[crm]]">CRM</a> sayfasında müşteri ve iş ortağı erişiminin nasıl ele alındığını okuyabilirsiniz.</p>',
            'callout_title' => 'Deneme Hesabıyla Sınayın',
            'callout_text' => 'Gerçek kullanıcıları davet etmeden önce her türden bir deneme hesabıyla giriş yapın ve neleri görebildiğini gözden geçirin.',
        ],
    ],
];

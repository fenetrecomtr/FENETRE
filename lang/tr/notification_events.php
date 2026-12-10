<?php

/*
| Bildirim olayı varsayılan metinleri: etiket, konu, e-posta gövdesi (Markdown) ve kısa metin (panel bildirimi / SMS).
| Yer tutucular `{{ yol }}` biçimindedir; kullanılabilir değişkenler `App\Enums\Comms\NotificationEvent` kataloğundadır.
| Yardımcılar: `{{ date:yol }}`, `{{ datetime:yol }}`, `{{ money:yol }}`.
*/

return [

    'actions' => [
        'open' => 'Ayrıntıları Görüntüle',
        'set_password' => 'Parolamı Belirle',
        'reset_password' => 'Parolamı Sıfırla',
        'unlock' => 'Kilidi Aç',
        'update_payment' => 'Ödeme Yöntemini Güncelle',
        'view_ticket' => 'Talebi Görüntüle',
        'renew' => 'Lisansı Yenile',
        'rate' => 'Hizmeti Değerlendir',
    ],

    'user' => [
        'invited' => [
            'label' => 'Yönetici Daveti',
            'subject' => '{{ brand.name }} yönetim paneline davet edildiniz',
            'body' => "{{ brand.name }} yönetim paneli için {{ role }} rolüyle bir hesap açıldı. Hesabınızı kullanmaya başlamak için parolanızı belirleyin.\n\nBu bağlantı {{ expires_hours }} saat geçerlidir ve yalnızca bir kez kullanılabilir. Bu daveti beklemiyorsanız bu e-postayı yok sayabilirsiniz.",
        ],
        'password_reset_by_admin' => [
            'label' => 'Yönetici Parola Sıfırlaması',
            'subject' => '{{ brand.name }} parola sıfırlama bağlantısı',
            'body' => "Bir yönetici hesabınız için parola sıfırlama başlattı. Yeni parolanızı aşağıdaki bağlantıdan belirleyin.\n\nBu bağlantı {{ expires_minutes }} dakika geçerlidir ve yalnızca bir kez kullanılabilir. Bu işlemi beklemiyorsanız lütfen yöneticinizle iletişime geçin.",
        ],
        'mfa_reset' => [
            'label' => 'MFA Sıfırlandı',
            'subject' => '{{ brand.name }} hesabınızın MFA’sı sıfırlandı',
            'body' => "Hesabınızın çok adımlı doğrulaması (MFA) bir yönetici tarafından sıfırlandı. Bir sonraki girişte MFA’yı yeniden kurmanız istenecek.\n\nBu işlemi beklemiyorsanız parolanızı değiştirin ve hemen yöneticinize bildirin.",
        ],
        'login_new_device' => [
            'label' => 'Yeni Cihazdan Giriş',
            'subject' => '{{ brand.name }} hesabınıza yeni bir cihazdan giriş yapıldı',
            'body' => "Hesabınıza daha önce kullanılmamış bir cihaz veya tarayıcıyla giriş yapıldı.\n\nIP adresi: {{ ip }} — Tarayıcı: {{ agent }}\n\nBu giriş size ait değilse parolanızı hemen değiştirin ve yöneticinize bildirin.",
            'short' => 'Hesabınıza yeni bir cihazdan giriş yapıldı (IP adresi: {{ ip }}).',
        ],
        'login_alert' => [
            'label' => 'Hatalı Giriş Uyarısı',
            'subject' => '{{ brand.name }} güvenlik uyarısı',
            'body' => '“{{ target_name }}” hesabına çok sayıda hatalı giriş denemesi yapıldı ve hesap geçici olarak kilitlendi.',
            'short' => '“{{ target_name }}” hesabına çok sayıda hatalı giriş denemesi yapıldı; hesap geçici olarak kilitlendi.',
        ],
        'locked' => [
            'label' => 'Hesap Kilitlendi',
            'subject' => 'Bir hesap hatalı girişler nedeniyle kilitlendi',
            'body' => '“{{ target_name }}” hesabı çok sayıda hatalı giriş denemesi nedeniyle geçici olarak kilitlendi. Giriş denemelerini kullanıcı günlüğünden inceleyebilirsiniz.',
            'short' => '“{{ target_name }}” hesabı hatalı girişler nedeniyle geçici olarak kilitlendi.',
        ],
        'account_locked' => [
            'label' => 'Hesabınız Kilitlendi',
            'subject' => 'Hesabınız geçici olarak kilitlendi',
            'body' => "Hesabınıza çok sayıda hatalı giriş denendiği için hesap geçici olarak kilitlendi. Bu girişleri siz yaptıysanız kilit süresi dolunca tekrar deneyebilirsiniz; beklemek istemiyorsanız aşağıdaki bağlantıyla kilidi hemen açabilirsiniz.\n\nBu bağlantı {{ unlock_minutes }} dakika geçerlidir. Bu denemeleri siz yapmadıysanız kilidi açtıktan sonra parolanızı değiştirin ve yöneticinize bildirin.",
        ],
        'email_changed' => [
            'label' => 'E-posta Adresi Değişti',
            'subject' => '{{ brand.name }} hesabınızın e-posta adresi değiştirildi',
            'body' => "Hesabınıza bağlı e-posta adresi değiştirildi. Bu e-posta eski adresinize bilgi olarak gönderilmiştir.\n\nBu değişikliği siz yapmadıysanız hemen yöneticinize bildirin.",
        ],
    ],

    'security' => [
        'sentinel_tamper' => [
            'label' => 'Sistem Hesabı Müdahalesi',
            'subject' => 'Kritik: korumalı sistem hesabına müdahale tespit edildi',
            'body' => 'Korumalı sistem hesabında izinsiz bir değişiklik veya bütünlük ihlali tespit edildi. Hemen yönetim panelinden etkinlik günlüğünü inceleyin ve erişim bilgilerini doğrulayın.',
            'short' => 'Kritik: korumalı sistem hesabına müdahale tespit edildi. Etkinlik günlüğünü hemen inceleyin.',
        ],
    ],

    'license' => [
        'issued' => [
            'label' => 'Lisans Oluşturuldu',
            'subject' => 'Lisansınız hazır',
            'body' => "{{ customer.name }} için {{ plan.name }} lisansı oluşturuldu. Lisans anahtarı ipucu: {{ license.hint }}. Lisansınız {{ date:license.expires_at }} tarihine kadar geçerlidir.\n\nLisansınızın ayrıntılarını ve kurulum adımlarını hesabınızdan görüntüleyebilirsiniz.",
        ],
        'activated' => [
            'label' => 'Lisans Etkinleştirildi',
            'subject' => 'Lisansınız etkinleştirildi',
            'body' => "{{ customer.name }} lisansı ({{ license.hint }}) {{ installation.domain }} alan adında etkinleştirildi.\n\nBu işlemi siz yapmadıysanız lütfen bizimle iletişime geçin.",
        ],
        'expiring' => [
            'label' => 'Lisans Süresi Doluyor',
            'subject' => 'Lisansınızın süresi {{ days:license.days_left }} içinde doluyor',
            'body' => "{{ customer.name }} için {{ plan.name }} lisansının ({{ license.hint }}) süresi {{ date:license.expires_at }} tarihinde, yani {{ days:license.days_left }} içinde doluyor.\n\nKesinti yaşamamak için lisansı süresi dolmadan yenileyin.",
            'short' => '{{ customer.name }} lisansı ({{ license.hint }}) {{ days:license.days_left }} içinde sona eriyor.',
        ],
        'expired' => [
            'label' => 'Lisans Süresi Doldu',
            'subject' => 'Lisansınızın süresi doldu',
            'body' => "{{ customer.name }} için {{ plan.name }} lisansının ({{ license.hint }}) süresi {{ date:license.expires_at }} tarihinde doldu.\n\nHizmetin kesintisiz sürmesi için lisansı yenileyin.",
            'short' => '{{ customer.name }} lisansının ({{ license.hint }}) süresi doldu.',
        ],
        'suspended' => [
            'label' => 'Lisans Askıya Alındı',
            'subject' => 'Lisansınız askıya alındı',
            'body' => "{{ customer.name }} lisansı ({{ license.hint }}) askıya alındı. Neden: {{ reason }}\n\nKonuyu çözmek için lütfen bizimle iletişime geçin.",
            'short' => '{{ customer.name }} lisansı ({{ license.hint }}) askıya alındı: {{ reason }}',
        ],
        'revoked' => [
            'label' => 'Lisans İptal Edildi',
            'subject' => 'Lisansınız iptal edildi',
            'body' => "{{ customer.name }} lisansı ({{ license.hint }}) iptal edildi. Neden: {{ reason }}\n\nBu iptali yanlış bulduğunuzu düşünüyorsanız lütfen bizimle iletişime geçin.",
            'short' => '{{ customer.name }} lisansı ({{ license.hint }}) iptal edildi: {{ reason }}',
        ],
        'domain_conflict' => [
            'label' => 'Lisans Alan Adı Çakışması',
            'subject' => 'Lisans için alan adı çakışması',
            'body' => '{{ customer.name }} lisansı ({{ license.hint }}) birden fazla yerde kullanılıyor gibi görünüyor; çakışan alan adı: {{ domain }}. Etkinleştirmeleri inceleyin ve gerekirse lisansı kısıtlayın.',
            'short' => '{{ customer.name }} lisansında ({{ license.hint }}) alan adı çakışması: {{ domain }}',
        ],
        'activation_limit_reached' => [
            'label' => 'Etkinleştirme Sınırına Ulaşıldı',
            'subject' => 'Lisansın etkinleştirme sınırına ulaşıldı',
            'body' => '{{ customer.name }} lisansı ({{ license.hint }}) izin verilen {{ limit }} etkinleştirmenin tamamına ulaştı. Yeni bir alan adında kullanmak için mevcut bir etkinleştirmeyi kaldırın veya lisansınızı yükseltin.',
            'short' => '{{ customer.name }} lisansı ({{ license.hint }}) etkinleştirme sınırına ({{ limit }}) ulaştı.',
        ],
        'module_requested' => [
            'label' => 'Modül Talebi',
            'subject' => 'Yeni modül talebi: {{ module.name }}',
            'body' => '{{ customer.name }}, {{ installation.domain }} kurulumu için “{{ module.name }}” modülünü talep etti. Talebi inceleyin ve onaylayın ya da reddedin.',
            'short' => '{{ customer.name }} “{{ module.name }}” modülünü talep etti ({{ installation.domain }}).',
        ],
        'module_granted' => [
            'label' => 'Modül Lisansa Eklendi',
            'subject' => '“{{ module.name }}” modülü lisansınıza eklendi',
            'body' => '{{ customer.name }} lisansına ({{ license.hint }}) “{{ module.name }}” modülü eklendi. Modül, kurulumunuzun bir sonraki lisans denetiminde otomatik olarak etkinleşir.',
        ],
        'check_failure_spike' => [
            'label' => 'Lisans Kontrol Hatası Artışı',
            'subject' => 'Lisans kontrol hatalarında artış',
            'body' => 'Son {{ window_minutes }} dakikada lisans kontrol isteklerinin %{{ failure_rate }} oranında hata verdiği görüldü. Lisans kontrol günlüğünü ve imza anahtarını inceleyin.',
            'short' => 'Lisans kontrol hataları arttı: son {{ window_minutes }} dakikada %{{ failure_rate }}.',
        ],
    ],

    'release' => [
        'published' => [
            'label' => 'Sürüm Yayımlandı',
            'subject' => 'Yeni sürüm yayımlandı: {{ release.version }}',
            'body' => "{{ release.version }} sürümü ({{ release.channel }} kanalı) yayımlandı.\n\n{{ release.notes }}\n\nGüncellemeyi yönetim panelinizdeki güncelleme sayfasından başlatabilirsiniz.",
            'short' => '{{ release.version }} sürümü ({{ release.channel }}) yayımlandı.',
        ],
        'withdrawn' => [
            'label' => 'Sürüm Geri Çekildi',
            'subject' => '{{ release.version }} sürümü geri çekildi',
            'body' => "{{ release.version }} sürümü geri çekildi. Neden: {{ reason }}\n\nBu sürümü henüz kurmadıysanız kurmayın; kurduysanız bir sonraki düzeltme sürümünü bekleyin.",
            'short' => '{{ release.version }} sürümü geri çekildi: {{ reason }}',
        ],
    ],

    'signing_key' => [
        'check_failed' => [
            'label' => 'İmza Anahtarı Denetimi Başarısız',
            'subject' => 'Kritik: imza anahtarı denetimi başarısız',
            'body' => 'İmza anahtarı ({{ key.fingerprint }}) denetimi başarısız oldu: {{ reason }}. Güncelleme paketlerinin ve lisans yanıtlarının imzalanması etkilenebilir; hemen anahtar yönetimini inceleyin.',
            'short' => 'Kritik: imza anahtarı ({{ key.fingerprint }}) denetimi başarısız: {{ reason }}',
        ],
        'rotation_due' => [
            'label' => 'İmza Anahtarı Yenileme Zamanı',
            'subject' => 'İmza anahtarının yenilenmesi gerekiyor',
            'body' => 'İmza anahtarının ({{ key.fingerprint }}) yaşı {{ days:key_age_days }}; planlı yenileme zamanı geldi. Kesinti yaşamamak için anahtar rotasyonunu zamanında yapın.',
            'short' => 'İmza anahtarının ({{ key.fingerprint }}) yaşı {{ days:key_age_days }}; yenilenmesi gerekiyor.',
        ],
    ],

    'payment' => [
        'succeeded' => [
            'label' => 'Ödeme Alındı',
            'subject' => 'Ödemeniz alındı',
            'body' => "{{ money:payment.amount }} tutarındaki ödemeniz başarıyla alındı. Sipariş numarası: {{ order.number }}, fatura numarası: {{ invoice.number }}.\n\nFaturanıza ve ödeme ayrıntılarına hesabınızdan ulaşabilirsiniz. Teşekkür ederiz.",
        ],
        'failed' => [
            'label' => 'Ödeme Başarısız',
            'subject' => 'Ödemeniz tamamlanamadı',
            'body' => "{{ customer.name }} için {{ money:payment.amount }} tutarındaki ödeme tamamlanamadı. Neden: {{ reason }}\n\nÖdeme yöntemini kontrol edip yeniden deneyin.",
            'short' => '{{ customer.name }} için {{ money:payment.amount }} tutarındaki ödeme başarısız: {{ reason }}',
        ],
        'refunded' => [
            'label' => 'Ödeme İade Edildi',
            'subject' => 'Ödemeniz iade edildi',
            'body' => "{{ customer.name }} için {{ invoice.number }} numaralı faturaya ait {{ money:payment.amount }} tutarındaki ödeme iade edildi.\n\nİadenin hesabınıza yansıması bankanıza bağlı olarak birkaç iş günü sürebilir.",
            'short' => '{{ invoice.number }} numaralı faturaya ait {{ money:payment.amount }} iade edildi ({{ customer.name }}).',
        ],
        'webhook_invalid' => [
            'label' => 'Geçersiz Ödeme Bildirimi',
            'subject' => 'Ödeme sağlayıcısından geçersiz imzalı bildirim geldi',
            'body' => '{{ provider }} sağlayıcısından gelen bir ödeme bildiriminin imzası doğrulanamadı ve reddedildi. Bu bir saldırı girişimi ya da yanlış yapılandırılmış bir webhook anahtarı olabilir; ödeme ayarlarını kontrol edin.',
            'short' => '{{ provider }} bildiriminin imzası doğrulanamadı ve reddedildi.',
        ],
        'mismatch' => [
            'label' => 'Ödeme Tutarı Uyuşmazlığı',
            'subject' => 'Kritik: ödeme tutarı veya para birimi uyuşmuyor',
            'body' => '{{ provider }} sağlayıcısından gelen ödeme, {{ order.number }} numaralı siparişle uyuşmuyor. Beklenen: {{ expected_amount }}, alınan: {{ received_amount }}. Sipariş otomatik tamamlanmadı; ödemeyi elle inceleyin.',
            'short' => 'Kritik: {{ order.number }} siparişinde tutar uyuşmazlığı (beklenen {{ expected_amount }}, alınan {{ received_amount }}).',
        ],
        'ledger_drift' => [
            'label' => 'Defter Bakiyesi Sapması',
            'subject' => 'Kritik: müşteri defter bakiyesi belgelerle uyuşmuyor',
            'body' => '{{ customer.name }} müşterisinin {{ currency }} defter bakiyesi belgelerden hesaplanan alacakla uyuşmuyor. Beklenen: {{ expected_amount }}, defterdeki: {{ actual_amount }}, sapma: {{ drift }}. Otomatik düzeltme yapılmadı; defter kayıtlarını ve ilgili belgeleri inceleyin.',
            'short' => 'Kritik: {{ customer.name }} defter sapması (beklenen {{ expected_amount }}, defterdeki {{ actual_amount }}, sapma {{ drift }}).',
        ],
    ],

    'subscription' => [
        'renewal_upcoming' => [
            'label' => 'Yenileme Yaklaşıyor',
            'subject' => 'Aboneliğiniz yakında yenilenecek',
            'body' => "{{ customer.name }} için {{ plan.name }} aboneliği {{ date:subscription.renews_at }} tarihinde {{ money:payment.amount }} tutarıyla yenilenecek.\n\nÖdeme yönteminizin güncel olduğundan emin olun; aboneliği hesabınızdan yönetebilirsiniz.",
        ],
        'trial_ending' => [
            'label' => 'Deneme Süresi Bitiyor',
            'subject' => 'Deneme süreniz yakında bitiyor',
            'body' => "{{ customer.name }} için {{ plan.name }} deneme süresi {{ date:subscription.trial_ends_at }} tarihinde sona erecek. Süre dolduğunda abonelik kendiliğinden yenilenmez ve hizmete erişiminiz kapanır.\n\nKesintisiz devam etmek için bitiş tarihinden önce hesabınızdan bir plan satın alın.",
        ],
        'renewal_failed' => [
            'label' => 'Yenileme Başarısız',
            'subject' => 'Aboneliğiniz yenilenemedi',
            'body' => "{{ customer.name }} için {{ plan.name }} aboneliği yenilenemedi; {{ money:payment.amount }} tutarındaki ödeme alınamadı. Neden: {{ reason }}\n\nHizmetin kesilmemesi için ödeme yöntemini güncelleyin.",
            'short' => '{{ customer.name }} için {{ plan.name }} aboneliği yenilenemedi: {{ reason }}',
        ],
        'renewed' => [
            'label' => 'Abonelik Yenilendi',
            'subject' => 'Aboneliğiniz yenilendi',
            'body' => '{{ customer.name }} için {{ plan.name }} aboneliği yenilendi ve {{ money:payment.amount }} tahsil edildi. Bir sonraki yenileme tarihi: {{ date:subscription.renews_at }}.',
        ],
        'cancelled' => [
            'label' => 'Abonelik İptal Edildi',
            'subject' => 'Aboneliğiniz iptal edildi',
            'body' => "{{ customer.name }} için {{ plan.name }} aboneliği iptal edildi ve {{ date:subscription.ends_at }} tarihinde sona erecek.\n\nFikrinizi değiştirirseniz bitiş tarihinden önce aboneliği yeniden başlatabilirsiniz.",
            'short' => '{{ customer.name }} için {{ plan.name }} aboneliği iptal edildi; bitiş: {{ date:subscription.ends_at }}.',
        ],
    ],

    'billing' => [
        'invoice_issued' => [
            'label' => 'Fatura Düzenlendi',
            'subject' => '{{ invoice.number }} numaralı faturanız hazır',
            'body' => "{{ customer.name }} adına {{ invoice.number }} numaralı fatura düzenlendi. Tutar: {{ money:invoice.total }}, son ödeme tarihi: {{ date:invoice.due_at }}.\n\nFaturanızı hesabınızdan görüntüleyebilir ve indirebilirsiniz.",
        ],
        'invoice_overdue' => [
            'label' => 'Fatura Vadesi Geçti',
            'subject' => '{{ invoice.number }} numaralı faturanın vadesi geçti',
            'body' => "{{ customer.name }} adına düzenlenen {{ invoice.number }} numaralı faturanın ({{ money:invoice.total }}) son ödeme tarihi {{ date:invoice.due_at }} idi ve ödeme henüz alınmadı.\n\nHizmetin aksamaması için ödemeyi en kısa sürede tamamlayın.",
            'short' => '{{ invoice.number }} numaralı faturanın vadesi geçti ({{ customer.name }}, {{ money:invoice.total }}).',
        ],
    ],

    'support' => [
        'ticket_received' => [
            'label' => 'Talep Alındı',
            'subject' => 'Destek talebiniz alındı (#{{ ticket.number }})',
            'body' => "“{{ ticket.subject }}” konulu destek talebinizi aldık. Talep numaranız: {{ ticket.number }}.\n\nEkibimiz en kısa sürede size dönecektir. Bu e-postayı yanıtlayarak talebinize ek bilgi gönderebilirsiniz.",
        ],
        'ticket_lookup' => [
            'label' => 'Destek Taleplerim Bağlantısı',
            'subject' => 'Destek taleplerinize erişim bağlantınız',
            'body' => "Destek taleplerinizi görüntülemek için aşağıdaki bağlantıyı kullanın. Bağlantı sınırlı süre geçerlidir ve yalnızca sizin adresinize gönderildi.\n\nBu isteği siz yapmadıysanız bu e-postayı yok sayabilirsiniz.",
        ],
        'ticket_created' => [
            'label' => 'Yeni Destek Talebi',
            'subject' => 'Yeni destek talebi: #{{ ticket.number }}',
            'short' => '{{ customer.name }} yeni bir talep açtı: #{{ ticket.number }} — {{ ticket.subject }}',
        ],
        'ticket_assigned' => [
            'label' => 'Talep Atandı',
            'subject' => 'Size bir destek talebi atandı: #{{ ticket.number }}',
            'body' => '#{{ ticket.number }} numaralı “{{ ticket.subject }}” talebi {{ assigned_by }} tarafından size atandı.',
            'short' => '#{{ ticket.number }} numaralı talep size atandı ({{ assigned_by }}).',
        ],
        'ticket_replied_staff' => [
            'label' => 'Talebe Yanıt Verildi',
            'subject' => 'Destek talebinize yanıt verildi (#{{ ticket.number }})',
            'body' => "“{{ ticket.subject }}” talebinize {{ agent.name }} yanıt verdi:\n\n> {{ reply.excerpt }}\n\nYanıtın tamamını görmek ve cevap vermek için aşağıdaki bağlantıyı kullanın ya da bu e-postayı yanıtlayın.",
        ],
        'ticket_replied_customer' => [
            'label' => 'Müşteri Yanıtı',
            'subject' => 'Talepte müşteri yanıtı: #{{ ticket.number }}',
            'short' => '{{ customer.name }} #{{ ticket.number }} numaralı talebi yanıtladı: {{ ticket.subject }}',
        ],
        'ticket_sla_warning' => [
            'label' => 'SLA Uyarısı',
            'subject' => 'SLA süresi dolmak üzere: #{{ ticket.number }}',
            'body' => '#{{ ticket.number }} numaralı “{{ ticket.subject }}” talebinin SLA hedef süresi {{ datetime:sla.due_at }} tarihinde doluyor. İhlali önlemek için talebi öncelikle ele alın.',
            'short' => '#{{ ticket.number }} talebinin SLA süresi {{ datetime:sla.due_at }} tarihinde doluyor.',
        ],
        'ticket_sla_breached' => [
            'label' => 'SLA İhlali',
            'subject' => 'Kritik: SLA ihlal edildi: #{{ ticket.number }}',
            'body' => '#{{ ticket.number }} numaralı “{{ ticket.subject }}” talebinin SLA hedef süresi ({{ datetime:sla.due_at }}) aşıldı. Talebi derhal ele alın ve gerekirse yönetime bildirin.',
            'short' => 'Kritik: #{{ ticket.number }} talebinin SLA süresi ({{ datetime:sla.due_at }}) aşıldı.',
        ],
        'ticket_resolved' => [
            'label' => 'Talep Çözüldü',
            'subject' => 'Destek talebiniz çözüldü (#{{ ticket.number }})',
            'body' => "“{{ ticket.subject }}” konulu talebiniz çözüldü olarak işaretlendi.\n\nSorun devam ediyorsa talebe yanıt vererek yeniden açabilirsiniz.",
        ],
        'csat_request' => [
            'label' => 'Memnuniyet Anketi',
            'subject' => 'Aldığınız destekten memnun kaldınız mı?',
            'body' => '#{{ ticket.number }} numaralı “{{ ticket.subject }}” talebiniz çözüldü. Aldığınız hizmeti değerlendirmek yalnızca birkaç saniyenizi alır; görüşleriniz desteğimizi geliştirmemize yardımcı olur.',
        ],
    ],

    'monitoring' => [
        'installation_down' => [
            'label' => 'Kurulum Çöktü',
            'subject' => 'Kurulum erişilemiyor: {{ installation.name }}',
            'body' => "{{ installation.name }} ({{ installation.domain }}) kurulumu {{ datetime:since }} tarihinden beri erişilemiyor. Neden: {{ reason }}\n\nKurulumun durumunu ve son denetim sonuçlarını izleme sayfasından inceleyin.",
            'short' => 'Kritik: {{ installation.name }} ({{ installation.domain }}) {{ datetime:since }} tarihinden beri erişilemiyor: {{ reason }}',
        ],
        'installation_degraded' => [
            'label' => 'Kurulum Yavaşladı',
            'subject' => 'Kurulum performansı düştü: {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) yavaş yanıt veriyor: {{ reason }}',
        ],
        'installation_stale' => [
            'label' => 'Kurulumdan Sinyal Yok',
            'subject' => 'Kurulumdan sinyal gelmiyor: {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) kurulumundan {{ datetime:last_seen_at }} tarihinden beri sinyal alınamıyor.',
        ],
        'installation_flapping' => [
            'label' => 'Kurulum Dalgalanıyor',
            'subject' => 'Kurulum durumu dalgalanıyor: {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) kısa sürede {{ transitions }} kez durum değiştirdi.',
        ],
        'installation_recovered' => [
            'label' => 'Kurulum Düzeldi',
            'subject' => 'Kurulum yeniden erişilebilir: {{ installation.name }}',
            'body' => '{{ installation.name }} ({{ installation.domain }}) kurulumu yeniden erişilebilir durumda. Kesinti süresi: {{ duration }}.',
            'short' => '{{ installation.name }} yeniden erişilebilir (kesinti: {{ duration }}).',
        ],
        'incident_opened' => [
            'label' => 'Olay Açıldı',
            'subject' => 'Hizmet olayı: {{ incident.title }}',
            'body' => "Bir hizmet olayı açıldı: {{ incident.title }}\n\n{{ incident.summary }}\n\nGelişmeleri durum sayfasından ve izleme panelinden takip edebilirsiniz.",
            'short' => 'Olay açıldı: {{ incident.title }}',
        ],
        'incident_resolved' => [
            'label' => 'Olay Çözüldü',
            'subject' => 'Hizmet olayı çözüldü: {{ incident.title }}',
            'body' => "Şu hizmet olayı çözüldü: {{ incident.title }}\n\n{{ incident.summary }}\n\nYaşanan aksaklık için özür dileriz.",
            'short' => 'Olay çözüldü: {{ incident.title }}',
        ],
    ],

    'seo' => [
        'security_txt_expiring' => [
            'label' => 'security.txt Süresi Doluyor',
            'subject' => 'security.txt dosyasının süresi doluyor',
            'body' => 'security.txt dosyasının geçerlilik süresi {{ date:expires_at }} tarihinde, yani {{ days:days_left }} içinde doluyor. Güvenlik araştırmacılarının güncel iletişim bilgisine ulaşabilmesi için dosyayı yenileyin.',
            'short' => 'security.txt dosyasının süresi {{ days:days_left }} içinde doluyor ({{ date:expires_at }}).',
        ],
        'audit_regression' => [
            'label' => 'SEO Denetimi Geriledi',
            'subject' => 'SEO denetiminde gerileme tespit edildi',
            'short' => 'Son SEO denetiminde {{ issue_count }} yeni sorun bulundu.',
        ],
    ],

    'pwa' => [
        'health_degraded' => [
            'label' => 'PWA Sağlığı Bozuldu',
            'subject' => 'Uygulama (PWA) sağlık kontrolünde sorun var',
            'short' => 'PWA sağlık raporunda {{ issue_count }} sorun var.',
        ],
    ],

    'system' => [
        'digest_daily' => [
            'label' => 'Günlük Özet',
            'subject' => 'Günlük bildirim özetiniz: {{ digest.count }} bildirim',
            'body' => "Son 24 saatte {{ digest.count }} düşük öncelikli bildirim aldınız:\n\n{{ digest.items }}\n\nBu özeti Bildirim Tercihlerim sayfasından kapatabilirsiniz.",
        ],
        'queue_failures_high' => [
            'label' => 'Kuyruk Hataları Yüksek',
            'subject' => 'Başarısız kuyruk işi sayısı eşiği aştı',
            'body' => 'Başarısız kuyruk işi sayısı {{ failed_count }} değerine ulaştı (eşik: {{ threshold }}). Başarısız işleri inceleyin; gerekirse yeniden deneyin ya da nedenini giderin.',
            'short' => 'Başarısız kuyruk işi sayısı {{ failed_count }} (eşik: {{ threshold }}).',
        ],
        'mail_failover_activated' => [
            'label' => 'E-posta Yedek Sürücüye Geçti',
            'subject' => 'E-posta gönderimi yedek sürücüye geçti',
            'body' => 'Birincil e-posta sürücüsü ({{ from_driver }}) yanıt vermediği için gönderim yedek sürücüye ({{ to_driver }}) aktarıldı. Birincil sürücünün ayarlarını ve sağlayıcı durumunu kontrol edin.',
            'short' => 'E-posta gönderimi {{ from_driver }} yerine {{ to_driver }} sürücüsüne geçti.',
        ],
        'mail_bounce_rate_high' => [
            'label' => 'E-posta Geri Dönüş Oranı Yüksek',
            'subject' => 'E-posta geri dönüş oranı eşiği aştı',
            'body' => 'Kalıcı geri dönen e-postaların oranı %{{ bounce_rate }} seviyesine ulaştı (eşik: %{{ threshold }}). Gönderen alan adının itibarını korumak için alıcı listesini ve DNS kayıtlarını (SPF, DKIM, DMARC) kontrol edin.',
            'short' => 'E-posta geri dönüş oranı %{{ bounce_rate }} (eşik: %{{ threshold }}).',
        ],
        'sms_balance_low' => [
            'label' => 'SMS Bakiyesi Düşük',
            'subject' => 'SMS sağlayıcı bakiyesi eşiğin altına düştü',
            'body' => 'SMS sağlayıcı bakiyesi {{ balance }} değerine düştü (eşik: {{ threshold }}). Bakiye bittiğinde SMS bildirimleri gönderilemez; bakiyeyi yükleyin.',
            'short' => 'SMS bakiyesi düşük: {{ balance }} (eşik: {{ threshold }}).',
        ],
        'sms_failure_spike' => [
            'label' => 'SMS Hata Artışı',
            'subject' => 'SMS gönderim hatalarında artış',
            'body' => 'Son gönderimlerde SMS hata oranı %{{ failure_rate }} seviyesine çıktı. Sağlayıcı bilgilerini, bakiyeyi ve gönderen başlığı onayını kontrol edin.',
            'short' => 'SMS hata oranı %{{ failure_rate }} seviyesine çıktı.',
        ],
        'scheduler_stalled' => [
            'label' => 'Zamanlayıcı Durdu',
            'subject' => 'Kritik: zamanlanmış görevler çalışmıyor',
            'body' => 'Zamanlayıcıdan en son {{ datetime:last_seen_at }} tarihinde sinyal alındı. Zamanlanmış görevler (kur güncellemesi, lisans taraması, yedekleme) çalışmıyor olabilir; sunucudaki cron kaydını kontrol edin.',
            'short' => 'Kritik: zamanlayıcı durdu; son sinyal {{ datetime:last_seen_at }}.',
        ],
        'backup_failed' => [
            'label' => 'Yedekleme Başarısız',
            'subject' => 'Yedekleme başarısız oldu: {{ backup.name }}',
            'body' => "“{{ backup.name }}” yedeklemesi tamamlanamadı. Neden: {{ reason }}\n\nYedekleme sağlıklı olmadan veri kaybı riski vardır; sorunu giderip yedeklemeyi elle yeniden çalıştırın.",
            'short' => 'Yedekleme başarısız: {{ backup.name }} — {{ reason }}',
        ],
        'health_check_failed' => [
            'label' => 'Sağlık Kontrolü Başarısız',
            'subject' => 'Sistem sağlık kontrolü başarısız: {{ check.name }}',
            'body' => "“{{ check.name }}” sağlık kontrolü başarısız oldu: {{ reason }}\n\nSistem sağlığı sayfasından ayrıntıları inceleyin.",
            'short' => 'Sağlık kontrolü başarısız: {{ check.name }} — {{ reason }}',
        ],
        'disk_space_low' => [
            'label' => 'Disk Alanı Azaldı',
            'subject' => 'Sunucu disk alanı azalıyor',
            'body' => 'Disk kullanımı %{{ usage_percent }} seviyesine ulaştı (eşik: %{{ threshold }}). Alan dolarsa yedekleme, yükleme ve veritabanı yazma işlemleri durabilir; eski yedekleri ve günlükleri temizleyin.',
            'short' => 'Disk kullanımı %{{ usage_percent }} (eşik: %{{ threshold }}).',
        ],
    ],

    'webhook' => [
        'endpoint_disabled' => [
            'label' => 'Webhook Ucu Devre Dışı',
            'subject' => 'Webhook ucu devre dışı bırakıldı: {{ endpoint.name }}',
            'body' => "“{{ endpoint.name }}” webhook ucu devre dışı bırakıldı. Neden: {{ reason }}\n\nUç noktayı düzeltin ve webhook sayfasından yeniden etkinleştirin.",
            'short' => '“{{ endpoint.name }}” webhook ucu devre dışı bırakıldı: {{ reason }}',
        ],
    ],

    'api' => [
        'token_expiring' => [
            'label' => 'API Jetonu Süresi Doluyor',
            'subject' => 'API jetonunuzun süresi doluyor: {{ token.name }}',
            'body' => '“{{ token.name }}” adlı API jetonunun süresi {{ date:token.expires_at }} tarihinde, yani {{ days:days_left }} içinde doluyor. Bu jetonu kullanan entegrasyonların kesilmemesi için yeni bir jeton oluşturun.',
            'short' => '“{{ token.name }}” API jetonu {{ days:days_left }} içinde sona eriyor.',
        ],
        'token_abuse_suspected' => [
            'label' => 'API Jetonu Kötüye Kullanımı',
            'subject' => 'API jetonunda şüpheli kullanım: {{ token.name }}',
            'body' => '“{{ token.name }}” jetonuyla {{ ip }} adresinden art arda {{ attempts }} reddedilmiş veya sınırı aşan istek yapıldı. Jeton ele geçirilmiş olabilir; gerekirse iptal edin.',
            'short' => '“{{ token.name }}” jetonunda şüpheli kullanım: {{ ip }} adresinden {{ attempts }} reddedilen istek.',
        ],
    ],

];

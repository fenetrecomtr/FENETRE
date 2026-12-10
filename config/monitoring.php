<?php

/*
|--------------------------------------------------------------------------
| İzleme (kurulum sağlığı, bayat/dalgalı tespiti, olaylar)
|--------------------------------------------------------------------------
| Eşikler ve saklama süreleri `MonitoringSettings` ayarındadır (panelden değişir); burada yalnızca
| ortam/altyapı değerleri bulunur.
*/

return [

    'heartbeat' => [
        /* Dış sistemlerin "ben hayattayım" sinyali göndereceği uçlar. */
        'enabled' => (bool) env('MONITORING_HEARTBEAT_ENABLED', false),
        'prefix' => env('MONITORING_HEARTBEAT_PREFIX', 'monitor'),
    ],

    /*
     | SSRF koruması: özel/iç ağ adreslerine denetim yapılmasına yalnızca yerel geliştirmede izin verilir.
     | Üretimde true ise uygulama açılışta hata verir (sessizce yok sayılmaz).
     */
    'allow_private_targets' => (bool) env('MONITORING_ALLOW_PRIVATE_TARGETS', false),

    /* Yeni kurulum kaydedilir kaydedilmez izleyicisi açılsın mı (kapalıysa 5 dakikalık tur oluşturur). */
    'provision_on_create' => (bool) env('MONITORING_PROVISION_ON_CREATE', true),

    /* Denetim isteğinin User-Agent değeri; `{app}` uygulama adının slug'ıyla değiştirilir (marka koda yazılmaz). */
    'user_agent_template' => env('MONITORING_USER_AGENT', '{app}-monitor/1.0'),

    /* Bir kuyruk işinin denetim bütçesi (saniye): aşılınca kalan izleyiciler bir sonraki tura bırakılır. İş zaman aşımının (60 sn) altında kalmalıdır. */
    'batch_budget_seconds' => (int) env('MONITORING_BATCH_BUDGET', 45),

    /* DNS sorgusu için çözümleyici zaman aşımı ve deneme sayısı (sistem çözümleyicisine iletilir). */
    'dns' => [
        'timeout_seconds' => (int) env('MONITORING_DNS_TIMEOUT', 2),
        'attempts' => (int) env('MONITORING_DNS_ATTEMPTS', 2),
    ],

    /* İş kuyruğu işçisi bu süreden uzun sessizse (saniye) motor "durdu" sayılır. */
    'worker_stall_seconds' => (int) env('MONITORING_WORKER_STALL', 180),

    /* "Şimdi denetle" kullanıcı başına dakikalık sınır. */
    'manual_probe_per_minute' => 20,

    /* Kuyruk adları (supervisor işçileri bunları dinler). */
    'queues' => [
        'probe' => 'monitoring',
        'notify' => 'monitoring-notify',
    ],
];

<?php

/*
| İzleme motoru: komut çıktıları.
*/

return [
    'dispatch' => [
        'queued' => ':monitors izleyici :batches grup halinde denetim kuyruğuna yazıldı.',
    ],
    'probe' => [
        'not_found' => 'Bu kimliğe sahip bir izleyici bulunamadı.',
        'queued' => 'Denetim kuyruğa yazıldı.',
        'result' => ':domain: :outcome (:latency ms)',
    ],
    'evaluate' => [
        'done' => 'Değerlendirme tamamlandı: :changed durum değişimi, :reminders hatırlatma.',
    ],
    'critical' => [
        'outage_title' => 'Toplu kesinti şüphesi',
        'outage_body' => 'Denetim turunda :total izleyiciden :failed tanesi aynı anda başarısız oldu. Sorun büyük olasılıkla bu sunucunun çıkışında; sonuçlar yok sayıldı, kurulumlar kapalı ilan edilmedi.',
        'stopped_title' => 'İzleme motoru durdu',
        'stopped_body_scheduler' => 'Zamanlayıcı nabzı kesildi (son nabız: :since). Bayatlık hesabı durduruldu; zamanlayıcıyı kontrol edin.',
        'stopped_body_worker' => 'Kuyruk işçisi denetim işlerini almıyor. Bayatlık hesabı durduruldu; “:queue” kuyruğunun işçisini kontrol edin.',
        'tls_title' => 'Sertifika süresi doluyor',
        'tls_body' => 'Alan adının (:domain) sertifikası :days gün içinde (:date) sona eriyor.',
    ],
    'heartbeat' => [
        'done' => 'İzleme motoru nabzı yazıldı.',
    ],
    'reconcile' => [
        'done' => ':count pasif sinyal uzlaştırıldı.',
    ],
    'sync' => [
        'done' => ':count izleyici oluşturuldu.',
    ],
    'status' => [
        'state' => 'Durum',
        'count' => 'İzleyici Sayısı',
    ],
];

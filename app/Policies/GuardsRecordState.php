<?php

namespace App\Policies;

/**
 * İşaret arayüzü: `update`/`adjust` yeteneğinde kayıt durumunu (kesilmiş fatura, iptal edilmiş lisans,
 * yayımlanmış sürüm vb.) denetleyen politikalar bunu uygular. `Gate::before` bu politikalarda Sahip'i de
 * atlamaz; Sahip'in izni haritada zaten vardır, politika yalnızca kayıt durumunu denetler.
 */
interface GuardsRecordState {}

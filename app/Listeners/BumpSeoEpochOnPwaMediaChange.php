<?php

namespace App\Listeners;

use App\Models\PwaAsset;
use App\Support\Seo\SeoEpoch;
use Spatie\MediaLibrary\MediaCollections\Events\CollectionHasBeenClearedEvent;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

/** PWA ikon kaynağı eklenir ya da temizlenirse sayaç artar: önbelleğe alınan ikon sürümü (`BuildFingerprint`) yenilenir. */
final class BumpSeoEpochOnPwaMediaChange
{
    public function handle(MediaHasBeenAddedEvent|CollectionHasBeenClearedEvent $event): void
    {
        $owner = $event instanceof MediaHasBeenAddedEvent ? $event->media->model : $event->model;

        if ($owner instanceof PwaAsset) {
            SeoEpoch::bump();
        }
    }
}

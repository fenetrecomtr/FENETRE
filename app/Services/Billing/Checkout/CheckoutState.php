<?php

namespace App\Services\Billing\Checkout;

/** Dönüş sayfasının müşteriye gösterdiği, sağlayıcıdan bağımsız sonuç durumu. */
enum CheckoutState: string
{
    /** Ödeme alındı ve sipariş karşılandı (lisans/abonelik/fatura hazır). */
    case Success = 'success';

    /** Ödeme alındı; yetkiler ve fatura işleniyor. */
    case Activating = 'activating';

    /** Ödeme sağlayıcıda sonuçlanmadı (3D Secure/işleniyor). */
    case Processing = 'processing';

    /** Ödeme reddedildi; aynı siparişle yeniden denenebilir. */
    case Failed = 'failed';

    /** Ödeme tamamlanmadan dönüldü (vazgeçildi / hiç ödeme yapılmadı). */
    case Incomplete = 'incomplete';

    /** Sipariş süresi doldu. */
    case Expired = 'expired';

    /** Sipariş iptal edildi. */
    case Cancelled = 'cancelled';

    /** Para alındı ama yönetici incelemesi gerekiyor (tutar uyuşmazlığı vb.). */
    case Review = 'review';
}

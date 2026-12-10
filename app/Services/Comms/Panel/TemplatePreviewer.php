<?php

namespace App\Services\Comms\Panel;

use App\Enums\Comms\MessageChannel;
use App\Models\Comms\CommsTemplate;
use App\Models\User;
use App\Services\Comms\RenderedMessage;
use App\Services\Comms\TemplateRenderer;
use App\Support\Money;
use Illuminate\Support\Carbon;

/**
 * Şablon önizlemesi ve test gönderimi için örnek veri üretir ve şablonu gerçek çizim hattından (`TemplateRenderer`) geçirir.
 *
 * Önizleme, gönderimle aynı temizleyici ve kaçışlama yolunu kullanır; bu yüzden önizlemede görünen içerik
 * alıcıya giden içeriktir. Örnek değerler gerçek kişi/müşteri verisi değildir (yer tutucu adı, tarih ve tutar örnekleri).
 */
class TemplatePreviewer
{
    /** Tutar örneği alan adları (son bölüm); bu değişkenler `Money` nesnesi olarak örneklenir. */
    private const MONEY_FIELDS = ['total', 'amount', 'expected_amount', 'received_amount', 'balance'];

    public function __construct(private readonly TemplateRenderer $renderer) {}

    /** Şablonu verilen dilde, örnek verilerle çizer; şablon pasifse ya da içerik yoksa null. */
    public function render(CommsTemplate $template, string $locale, ?User $viewer = null): ?RenderedMessage
    {
        return $this->renderer->render($template->event, $template->channel, $locale, $this->sampleData($template, $viewer));
    }

    /**
     * Olayın beyaz listesindeki her değişken için örnek değer.
     *
     * @return array<string, mixed>
     */
    public function sampleData(CommsTemplate $template, ?User $viewer = null): array
    {
        $data = [];

        foreach ($template->event->spec()->variables as $path) {
            $data[$path] = $this->sampleValue($path);
        }

        $data['recipient.name'] = $viewer->name ?? '';
        $data['action_url'] = url('/');

        return $data;
    }

    /**
     * Şablonda kullanılabilir tüm değişkenler (ortak + olaya özgü), ekran rehberi için.
     *
     * @return list<string>
     */
    public function variables(CommsTemplate $template): array
    {
        return $template->event->spec()->allowedVariables();
    }

    /** Kanalın önizleme biçimi: e-posta HTML + düz metin, diğerleri yalnız metin. */
    public function hasHtml(CommsTemplate $template): bool
    {
        return $template->channel === MessageChannel::Mail;
    }

    private function sampleValue(string $path): mixed
    {
        $field = str_contains($path, '.') ? substr($path, (int) strrpos($path, '.') + 1) : $path;

        if (str_ends_with($field, '_at') || $field === 'since') {
            return Carbon::now()->addDays(14);
        }

        if (in_array($field, self::MONEY_FIELDS, true)) {
            return new Money('149.00', (string) config('billing.reporting_currency'));
        }

        return '['.$path.']';
    }
}

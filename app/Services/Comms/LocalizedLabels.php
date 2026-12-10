<?php

namespace App\Services\Comms;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Traits\Localizable;
use JsonSerializable;
use Stringable;

/**
 * Şablon değişkeni olarak taşınan, alıcının dilinde çevrilecek etiket listesi.
 *
 * Bildirimi üreten süreç (zamanlayıcı, kuyruk) kendi dilinde çalışır; etiketi orada çevirmek alıcıya yanlış dilde metin
 * gönderir. Bu nesne enum'ları taşır ve çeviriyi, şablon doldurulurken alıcının diliyle yapar (`in()`).
 * Dil verilmeyen yerlerde (günlük, JSON) o anki süreç dili kullanılır.
 */
final class LocalizedLabels implements JsonSerializable, Stringable
{
    use Localizable;

    /** @param  list<HasLabel|null>  $labels  Boş (null) öğeler atlanır. */
    public function __construct(private readonly array $labels, private readonly string $separator = ' - ') {}

    /** Etiketleri verilen dilde, ayırıcıyla birleştirir. */
    public function in(string $locale): string
    {
        return $this->withLocale($locale, fn (): string => collect($this->labels)
            ->filter()
            ->map(fn (HasLabel $label): string => $this->text($label))
            ->implode($this->separator));
    }

    /** Etiketin düz metni (HTML etiketi `Htmlable` ise işaretlemesiyle). */
    private function text(HasLabel $label): string
    {
        $text = $label->getLabel();

        return $text instanceof Htmlable ? $text->toHtml() : (string) $text;
    }

    public function __toString(): string
    {
        return $this->in(App::getLocale());
    }

    public function jsonSerialize(): string
    {
        return (string) $this;
    }
}

<?php

use App\Livewire\Support\LookupForm;
use App\Livewire\Support\TicketForm;
use Livewire\Livewire;

/*
| Destek formlarının dayanıklılığı: gönder düğmesi betik hazır olana dek kapalıdır (betiksiz düz POST gönderilemez), Livewire
| yeniden çizimleri açık basar ve istek hatası uyarısı her formda sunucudan gizli gelir.
*/

/** Formun gönder düğmesinin açılış etiketi. */
function submitButtonTag(string $html): string
{
    preg_match('/<button(?=[^>]*type="submit")[^>]*>/', $html, $match);

    return $match[0] ?? '';
}

it('renders the support submit buttons disabled until the script is ready', function () {
    $html = $this->get(route('support.portal.home'))->assertOk()->getContent();

    expect(preg_match_all('/<button(?=[^>]*type="submit")(?=[^>]*\sdisabled)(?=[^>]*data-awaits-script)[^>]*>/', $html))->toBe(2);
});

it('does not disable the button again on a Livewire re-render', function (string $component) {
    $rendered = Livewire::test($component)->call('$refresh')->html();

    expect(submitButtonTag($rendered))->toContain('type="submit"')->not->toContain('data-awaits-script')
        ->and(preg_match('/\sdisabled(?=[\s=>])/', submitButtonTag($rendered)))->toBe(0);
})->with(['ticket' => [TicketForm::class], 'lookup' => [LookupForm::class]]);

it('ships a hidden request error alert and a waiting note with every form in every language', function (string $locale) {
    $html = $this->get(route('support.portal.home', ['lang' => $locale]))->getContent();

    expect(preg_match_all('/<div data-request-error role="alert" hidden>/', $html))->toBe(2)
        ->and(preg_match_all('/<div data-script-wait role="status">/', $html))->toBe(2)
        ->and($html)->toContain(e(__('site_support_status.support.script_wait', [], $locale)));

    foreach (['network', 'offline', 'expired', 'throttled', 'server'] as $kind) {
        expect($html)->toContain('data-request-message="'.$kind.'"')->toContain(e(__('site_support_status.support.request_error.'.$kind, [], $locale)));
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('reveals the waiting note from the stylesheet, because deferred scripts wait behind a slow Livewire file', function () {
    $style = (string) file_get_contents(resource_path('css/ds/components/patterns.css'));

    expect($style)->toContain('animation: ui-script-wait 0s linear')->toContain('@media (scripting: none)');
});

it('suppresses the default Livewire confirm and modal and forgets a failed captcha load', function () {
    $script = (string) file_get_contents(resource_path('js/entries/site-support.js'));

    expect($script)->toContain('interceptRequest')->toContain('preventDefault();')->toContain('loading = null;')->toContain('releaseButtons(message.component.el)')
        ->toContain('delete box.dataset.turnstileMounted;');
});

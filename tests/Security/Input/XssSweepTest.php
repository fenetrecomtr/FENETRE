<?php

use App\Enums\Cms\FormKey;
use App\Enums\Cms\PageKind;
use App\Models\Customer;
use App\Models\User;
use App\Services\Support\EmailSanitizer;
use App\Site\Blocks\RichTextSanitizer;
use App\Site\Forms\FormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\SiteFixtures;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;
use Tests\Support\Security\HtmlProbe;
use Tests\Support\Security\Payloads;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
| XSS taraması: şablon/sayfa/blog/bilet/e-posta/panel alanlarındaki saldırı yükleri çıktıda KAÇIŞLI olmalı ya da temizlenmelidir.
| Kural: ham yük çıktıda aynen bulunmaz (tırnak, `<` ve `>` dönüştürülmüştür) ve işaretçi hiçbir çalıştırılabilir bağlamda yer almaz.
*/

/** Çalıştırılabilir bağlamda işaretçi var mı? (DOM tabanlı; öznitelik değerindeki metin sayılmaz) */
function hasExecutableMarker(string $html): bool
{
    return HtmlProbe::executes($html);
}

/** Metin düzeyinde ham yük bulunmaz; JSON-LD veri blokları (JSON kaçışlı, çalıştırılmaz) hariç tutulur. */
function withoutDataBlocks(string $html): string
{
    return preg_replace('#<script type="application/ld\+json">.*?</script>#s', '', $html) ?? $html;
}

dataset('xss', fn () => array_map(fn (string $payload): array => [$payload], Payloads::xss()));

it('strips scripts, handlers and unsafe schemes from the editor rich text sanitizer', function (string $payload) {
    $clean = (new RichTextSanitizer)->clean("<p>safe</p>{$payload}<a href=\"{$payload}\">x</a>");

    expect($clean)->not->toMatch('/<script|<svg|<img|\son[a-z]+=|(?:href|src)\s*=\s*"?\s*javascript:/i')->and(hasExecutableMarker($clean))->toBeFalse();
})->with('xss');

it('strips active content, remote images and relative links from inbound e-mail HTML', function (string $payload) {
    $clean = (new EmailSanitizer)->sanitize("<p>hi</p>{$payload}<img src=\"https://tracker.example.test/p.gif\"><a href=\"{$payload}\">x</a><iframe src=\"https://evil.example.test\"></iframe>");

    expect($clean)->not->toMatch('/<script|<svg|<img|<iframe|\son[a-z]+=|(?:href|src)\s*=\s*"?\s*javascript:|style=/i')->and(hasExecutableMarker($clean))->toBeFalse();
})->with('xss');

it('neutralizes mutation-XSS vectors in both sanitizers', function (string $vector) {
    foreach ([(new RichTextSanitizer)->clean($vector), (new EmailSanitizer)->sanitize($vector)] as $clean) {
        expect($clean)->not->toMatch('/<script|<svg|<math|<img|<iframe|\son[a-z]+=|javascript:|data:text\/html|vbscript:/i');
    }
})->with([
    'nested noscript' => '<noscript><p title="</noscript><img src=x onerror=alert(1)>">',
    'math namespace' => '<math><mtext><table><mglyph><style><!--</style><img title="--&gt;&lt;img src=x onerror=alert(1)&gt;">',
    'svg animate' => '<svg><animate onbegin=alert(1) attributeName=x dur=1s>',
    'entity scheme' => '<a href="jav&#x09;ascript:alert(1)">x</a>',
    'case scheme' => '<a href="JaVaScRiPt:alert(1)">x</a>',
    'data uri' => '<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">x</a>',
    'vbscript' => '<a href="vbscript:msgbox(1)">x</a>',
    'form action' => '<form action="javascript:alert(1)"><button>x</button></form>',
    'meta refresh' => '<meta http-equiv="refresh" content="0;url=javascript:alert(1)">',
    'base tag' => '<base href="https://evil.example.test/"><a href="/x">x</a>',
    'style expression' => '<p style="background:url(javascript:alert(1))">x</p>',
]);

it('escapes payloads in a public page title and in plain text block fields', function (string $payload) {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    SiteFixtures::page(PageKind::Standard, ['tr' => 'xss-sayfa'], [['type' => 'section_intro', 'data' => ['title' => $payload, 'text' => $payload, 'eyebrow' => $payload]]], $payload);

    $html = $this->get('/xss-sayfa/')->assertOk()->getContent();

    expect(withoutDataBlocks($html))->not->toContain($payload)->and(hasExecutableMarker($html))->toBeFalse();
})->with('xss');

it('escapes payloads in a blog post title, excerpt and listing', function (string $payload) {
    BlogFixtures::index();
    $post = BlogFixtures::post('xss-yazi');
    $post->translations()->update(['title' => $payload, 'excerpt' => $payload]);

    foreach (['/blog/', '/blog/xss-yazi/'] as $path) {
        // Sayfa gerçekten çizilmeli; 404 ya da yönlendirme yükü hiç göstermeden testi boşuna geçirirdi.
        $html = $this->get($path)->assertOk()->getContent();

        expect(withoutDataBlocks($html))->not->toContain($payload)->and(hasExecutableMarker($html))->toBeFalse("{$path} executes the payload");
    }
})->with('xss');

it('escapes the ticket subject and body in the customer portal', function (string $payload) {
    SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    [$ticket, $token] = PortalTestHelpers::ticketWithToken('ada@example.com', ['subject' => $payload, 'body' => $payload.' merhaba dünya']);

    $html = PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $token))->assertOk()->getContent();

    expect(withoutDataBlocks($html))->not->toContain($payload)->and(hasExecutableMarker($html))->toBeFalse();
})->with('xss');

it('escapes payloads in panel lists, record pages and the ticket conversation', function (string $payload) {
    SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    $this->actingAs(User::factory()->owner()->create());
    $customer = Customer::query()->create(['type' => 'organization', 'name' => $payload, 'legal_name' => $payload, 'email' => 'xss@example.test', 'locale' => 'tr', 'notes' => $payload]);
    [$ticket] = PortalTestHelpers::ticketWithToken('ada@example.com', ['subject' => $payload, 'body' => $payload.' merhaba dünya']);

    foreach (['/admin/customers', '/admin/customers/'.$customer->getRouteKey(), '/admin/customers/'.$customer->getRouteKey().'/edit', '/admin/support/tickets', '/admin/support/tickets/'.$ticket->getRouteKey()] as $path) {
        $html = $this->get($path)->assertOk()->getContent();

        expect(withoutDataBlocks($html))->not->toContain($payload)->and(hasExecutableMarker($html))->toBeFalse("{$path} executes the payload");
    }
})->with('xss');

it('escapes the entered values when the contact form is redisplayed with validation errors', function (string $payload) {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    // Geçerli (yeterince eski) belirteçle gönderilen hatalı form 422 ile aynı sayfada yeniden çizilir.
    $token = app(FormToken::class)->issue(FormKey::Contact, 'tr');
    $this->travel(3)->seconds();

    $response = $this->post('/forms/contact', ['name' => $payload, 'email' => 'not-an-email', 'message' => $payload, 'return_to' => 'contact', 'form_token' => $token])->assertStatus(422);
    $html = $response->getContent();

    expect($html)->toContain('data-site-form')
        ->and(withoutDataBlocks($html))->not->toContain($payload)
        ->and(hasExecutableMarker($html))->toBeFalse();
})->with('xss');

it('detects a real injection (the probe itself is not vacuous)', function (string $html) {
    expect(HtmlProbe::executes($html))->toBeTrue();
})->with([
    'event handler' => '<img src=x onerror="alert(\'xss-probe-7f3a\')">',
    'script body' => '<script>alert("xss-probe-7f3a")</script>',
    'javascript href' => '<a href="javascript:alert(\'xss-probe-7f3a\')">x</a>',
    'raw json-ld angle bracket' => '<script type="application/ld+json">{"name":"<img onerror=xss-probe-7f3a>"}</script>',
]);

it('does not flag escaped payloads and JSON-LD data blocks (no false positives)', function () {
    // JSON_HEX_TAG biçimi: `<` ve `>` ters eğik çizgili onaltılık dizilerle yazılır (burada ters eğik çizgi + "u003C").
    $jsonLd = '{"name":"'.chr(92).'u003Cimg onerror=xss-probe-7f3a'.chr(92).'u003E"}';
    $html = '<p>&lt;img src=x onerror=alert(1)&gt; xss-probe-7f3a</p><div data-x="onerror=xss-probe-7f3a"></div>'
        .'<script type="application/ld+json">'.$jsonLd.'</script>';

    expect(HtmlProbe::executes($html))->toBeFalse();
});

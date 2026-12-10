<?php

use App\Models\Cms\FormSubmission;
use App\Settings\GeneralSettings;
use App\Site\Forms\FormSubmittedMail;
use App\Support\DesignSystem\TokenCatalog;

/*
| Site formu bildirim e-postası: Markdown bileşenleri üstünde, tema renkleri satır içine alınmış, düz metin karşılığı dolu,
| ziyaretçi içeriği kaçışlanmış, yanıt adresi gönderen.
*/

/** @param  array<string, mixed>  $attributes */
function submission(array $attributes = []): FormSubmission
{
    return FormSubmission::factory()->create([
        'name' => 'Ayşe Yılmaz',
        'email' => 'ayse@example.com',
        'phone' => '+905551112233',
        'company' => 'Örnek Ltd.',
        'subject' => 'Fiyat bilgisi',
        'message' => "Merhaba,\nteklif almak istiyorum.",
        'locale' => 'tr',
        ...$attributes,
    ]);
}

beforeEach(function () {
    app(GeneralSettings::class)->fill(['site_name' => 'Contoso Test Brand'])->save();
});

it('renders the notification with brand, fields, message and reference in the html part', function () {
    $submission = submission();
    $html = (new FormSubmittedMail($submission))->render();

    expect($html)->toContain('Contoso Test Brand')
        ->toContain('Ayşe Yılmaz')->toContain('ayse@example.com')->toContain('+905551112233')->toContain('Örnek Ltd.')->toContain('Fiyat bilgisi')
        ->toContain('Türkçe')->toContain('teklif almak istiyorum.')
        ->toContain($submission->public_id)
        ->toContain(__('site_ops.mail.intro', ['form' => $submission->form_key->label()], 'tr'))
        ->toContain(__('site_ops.mail.reply_hint', [], 'tr'));
});

it('inlines the design-token theme instead of the framework default', function () {
    $html = (new FormSubmittedMail(submission()))->render();

    // Tema CSS'i satır içine alınır: vurgu rengi bağlantıya ve panele, Geist yazı tipi gövdeye gelir.
    expect($html)->toContain(app(TokenCatalog::class)->color('color-primary'))->toContain('Geist')->not->toContain('#18181b')->not->toContain('laravel.com');
});

it('fills the plain-text alternative with the same information and no markup', function () {
    $submission = submission();
    $mail = new FormSubmittedMail($submission);

    $mail->assertSeeInText('Contoso Test Brand');
    $mail->assertSeeInText('Ayşe Yılmaz');
    $mail->assertSeeInText('ayse@example.com');
    $mail->assertSeeInText("Merhaba,\nteklif almak istiyorum.");
    $mail->assertSeeInText($submission->public_id);
    $mail->assertDontSeeInText('<');
    $mail->assertDontSeeInText('&amp;');
    $mail->assertDontSeeInText('&copy;');
});

it('sets the sender as reply-to, writes in the default language even for a visitor in another one and keeps the subject format', function () {
    $submission = submission(['locale' => 'de']);
    $mail = new FormSubmittedMail($submission);

    $mail->assertHasReplyTo('ayse@example.com');
    $mail->assertHasSubject(__('site_ops.mail.subject', ['brand' => app(GeneralSettings::class)->brand_name, 'form' => $submission->form_key->label()], 'tr'));
    expect($mail->locale)->toBe(config('locales.default'))
        ->and($mail->render())->toContain(__('site_ops.mail.reply_hint', [], 'tr'))->not->toContain(__('site_ops.mail.reply_hint', [], 'de'));
});

it('escapes visitor content so it cannot turn into markup, links or table breaks', function () {
    $submission = submission([
        'name' => 'Eve | Mallory',
        'subject' => '[Giriş](https://evil.example/login) **önemli**',
        'message' => "<script>alert(1)</script> <img src=x onerror=1>\n\n# Başlık\n[tıkla](https://evil.example)\n    kod gibi",
    ]);

    $html = (new FormSubmittedMail($submission))->render();

    expect($html)->toContain('Eve | Mallory')
        ->not->toContain('href="https://evil.example')->not->toContain('<script>alert')->not->toContain('<img src=x')
        ->not->toContain('<strong>')->not->toContain('<h1>#')->not->toContain('<pre>')->not->toContain('<code>')
        ->toContain('alert(1)')->toContain('evil.example');
});

it('keeps line breaks and paragraphs of the message', function () {
    $html = (new FormSubmittedMail(submission(['message' => "Birinci satır\nİkinci satır\n\nYeni paragraf"])))->render();

    expect($html)->toContain('Birinci satır<br>')->toContain('İkinci satır')->toContain('Yeni paragraf');
});

it('omits empty optional fields instead of printing blank rows', function () {
    $html = (new FormSubmittedMail(submission(['phone' => null, 'company' => null, 'subject' => null])))->render();

    expect($html)->not->toContain(__('site_ops.mail.fields.phone', [], 'tr'))->not->toContain(__('site_ops.mail.fields.company', [], 'tr'))->not->toContain(__('site_ops.mail.fields.subject', [], 'tr'));
});

it('strips control characters from plain values and collapses blank lines', function () {
    expect(FormSubmittedMail::cleanText("a\x00b\r\nc\n\n\n\nd", multiline: true))->toBe("ab\nc\n\nd")
        ->and(FormSubmittedMail::cleanText("a\n b\t c"))->toBe('a b c')
        ->and(FormSubmittedMail::escapeMarkdown('a*b_c|d'))->toBe('a\\*b\\_c\\|d');
});

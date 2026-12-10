<?php

use App\Models\SeoTextFile;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Seo\Enums\TextFileKey;

/** security.txt kaydı: kurulum göçü satırı oluşturur, varsayılan kapalıdır. */
function securityTxtFile(): SeoTextFile
{
    return SeoTextFile::query()->where('key', TextFileKey::Security->value)->firstOrFail();
}

function setSupportEmail(?string $email): void
{
    $general = app(GeneralSettings::class);
    $general->support_email = $email;
    $general->save();
}

function resetSecurityTxt(): void
{
    $seo = app(SeoSettings::class);
    $seo->security_contacts = [];
    $seo->security_expires = null;
    $seo->save();
    securityTxtFile()->forceFill(['is_enabled' => false])->save();
}

it('fills the contact from the support email, sets a valid expiry and enables the file', function () {
    resetSecurityTxt();
    setSupportEmail('destek@example.com');

    $this->artisan('ops:security-txt:enable')->assertSuccessful();

    $seo = app(SeoSettings::class)->refresh();

    expect($seo->security_contacts)->toBe(['mailto:destek@example.com'])
        ->and(now()->diffInDays($seo->security_expires, false))->toBeGreaterThan(300)->toBeLessThanOrEqual(365)
        ->and(securityTxtFile()->is_enabled)->toBeTrue();

    $this->get('/.well-known/security.txt')->assertOk()->assertSee('Contact: mailto:destek@example.com', false);
});

it('never overwrites a contact or a valid expiry the administrator already entered', function () {
    resetSecurityTxt();
    setSupportEmail('destek@example.com');
    $seo = app(SeoSettings::class);
    $seo->security_contacts = ['https://example.com/report'];
    $seo->security_expires = now()->addDays(120)->toDateString();
    $seo->save();

    $this->artisan('ops:security-txt:enable')->assertSuccessful();

    $seo = app(SeoSettings::class)->refresh();

    expect($seo->security_contacts)->toBe(['https://example.com/report'])
        ->and($seo->security_expires)->toBe(now()->addDays(120)->toDateString());
});

it('renews an expiry that is about to lapse', function () {
    resetSecurityTxt();
    setSupportEmail('destek@example.com');
    $seo = app(SeoSettings::class);
    $seo->security_expires = now()->addDays(5)->toDateString();
    $seo->save();

    $this->artisan('ops:security-txt:enable')->assertSuccessful();

    expect(now()->diffInDays(app(SeoSettings::class)->refresh()->security_expires, false))->toBeGreaterThan(300);
});

it('refuses to publish without any contact and writes nothing', function () {
    resetSecurityTxt();
    setSupportEmail(null);

    $this->artisan('ops:security-txt:enable')->assertFailed();

    expect(app(SeoSettings::class)->refresh()->security_contacts)->toBe([])
        ->and(securityTxtFile()->is_enabled)->toBeFalse();
});

it('shows what it would do on a dry run without writing', function () {
    resetSecurityTxt();
    setSupportEmail('destek@example.com');

    $this->artisan('ops:security-txt:enable', ['--dry-run' => true])->assertSuccessful();

    expect(app(SeoSettings::class)->refresh()->security_contacts)->toBe([])
        ->and(securityTxtFile()->is_enabled)->toBeFalse();
});

it('writes nothing and keeps the file closed when an existing contact is invalid', function () {
    resetSecurityTxt();
    $seo = app(SeoSettings::class);
    $seo->security_contacts = ['not a valid contact'];
    $seo->save();

    $this->artisan('ops:security-txt:enable')->assertFailed();

    expect(app(SeoSettings::class)->refresh()->security_expires)->toBeNull()
        ->and(securityTxtFile()->is_enabled)->toBeFalse();
});

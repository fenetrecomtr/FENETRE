<?php

use App\Support\Lang\LangFiles;
use App\Support\Lang\LangQualityAudit;
use Tests\Feature\Lang\LangFixture;

beforeEach(function () {
    config([
        'locales.source' => 'tr',
        'locales.supported' => ['tr' => 'Türkçe', 'en' => 'English', 'de' => 'Deutsch', 'fr' => 'Français', 'nl' => 'Nederlands'],
    ]);
});

afterEach(function () {
    if (isset($this->root)) {
        LangFixture::cleanup($this->root);
    }
});

/** @return list<string> "tür dil/grup.anahtar" listesi */
function qualityIssues(string $root): array
{
    return array_map(
        fn (array $issue): string => "{$issue['type']} {$issue['locale']}/{$issue['group']}.{$issue['key']}",
        (new LangQualityAudit(new LangFiles($root.'/lang')))->run(),
    );
}

/** Tek anahtarlık geçici dil kökü kurar; $values dil => değer eşlemesidir. */
function qualityFixture(string $key, array $values): string
{
    $lang = [];

    foreach ($values as $locale => $value) {
        $lang[$locale] = ['demo' => [$key => $value]];
    }

    return LangFixture::make($lang);
}

it('passes on the real language files', function () {
    $issues = (new LangQualityAudit(new LangFiles))->run();

    expect(array_map(fn (array $i): string => "{$i['type']} {$i['locale']} {$i['group']}.{$i['key']}: {$i['detail']}", $issues))->toBe([]);
});

it('flags a translation left identical to english', function () {
    $this->root = qualityFixture('hint', [
        'tr' => 'Kayıt başarılı', 'en' => 'Record saved', 'de' => 'Record saved', 'fr' => 'Enregistré', 'nl' => 'Opgeslagen',
    ]);

    expect(qualityIssues($this->root))->toBe(['untranslated de/demo.hint']);
});

it('allows brands and loanwords identical to english', function () {
    $this->root = qualityFixture('brand', [
        'tr' => 'Stripe', 'en' => 'Stripe', 'de' => 'Stripe', 'fr' => 'Stripe', 'nl' => 'Stripe',
    ]);

    expect(qualityIssues($this->root))->toBe([]);
});

it('flags english words inside translated text', function () {
    $this->root = qualityFixture('hint', [
        'tr' => 'Kaydedildi', 'en' => 'Saved', 'de' => 'Please wait', 'fr' => 'Enregistré', 'nl' => 'Opgeslagen',
    ]);

    expect(qualityIssues($this->root))->toContain('english_leak de/demo.hint');
});

it('flags informal address in dutch, german and french', function () {
    $this->root = qualityFixture('hint', [
        'tr' => 'Kaydedildi', 'en' => 'Saved', 'de' => 'Prüfe dein Passwort', 'fr' => 'Vérifie ton mot de passe', 'nl' => 'Controleer je wachtwoord',
    ]);

    expect(qualityIssues($this->root))->toEqualCanonicalizing([
        'informal_address de/demo.hint', 'informal_address fr/demo.hint', 'informal_address nl/demo.hint',
    ]);
});

it('flags straight apostrophes and quotes but ignores markup', function () {
    $this->root = qualityFixture('hint', [
        'tr' => 'Hesap "A" için', 'en' => "Don't \"stop\"", 'de' => 'Wert <a href="x">Link</a>', 'fr' => 'L’aide', 'nl' => 'Opgeslagen',
    ]);

    expect(array_unique(qualityIssues($this->root)))->toEqualCanonicalizing(['typography tr/demo.hint', 'typography en/demo.hint']);
});

it('requires non-breaking spaces before french punctuation', function () {
    $this->root = qualityFixture('hint', [
        'tr' => 'Kaydedildi', 'en' => 'Saved', 'de' => 'Gespeichert', 'fr' => 'Enregistré : oui', 'nl' => 'Opgeslagen',
    ]);

    expect(qualityIssues($this->root))->toBe(['typography fr/demo.hint']);

    LangFixture::cleanup($this->root);
    $this->root = qualityFixture('hint', [
        'tr' => 'Kaydedildi', 'en' => 'Saved', 'de' => 'Gespeichert', 'fr' => "Enregistré\u{00A0}: oui", 'nl' => 'Opgeslagen',
    ]);

    expect(qualityIssues($this->root))->toBe([]);
});

it('uses parola instead of sifre in turkish', function () {
    $this->root = qualityFixture('hint', [
        'tr' => 'Şifrenizi girin', 'en' => 'Enter your password', 'de' => 'Geben Sie Ihr Passwort ein', 'fr' => 'Saisissez votre mot de passe', 'nl' => 'Voer uw wachtwoord in',
    ]);

    expect(qualityIssues($this->root))->toBe(['terminology tr/demo.hint']);
});

it('forbids emoji', function () {
    $this->root = qualityFixture('hint', [
        'tr' => 'Tamam '.mb_chr(0x1F389), 'en' => 'Done', 'de' => 'Fertig', 'fr' => 'Terminé', 'nl' => 'Klaar',
    ]);

    expect(qualityIssues($this->root))->toBe(['emoji tr/demo.hint']);
});

it('enforces title case on ui labels in turkish and english only', function () {
    $this->root = qualityFixture('label', [
        'tr' => 'Dil seçimi', 'en' => 'Save changes', 'de' => 'Änderungen speichern', 'fr' => 'Enregistrer les modifications', 'nl' => 'Wijzigingen opslaan',
    ]);

    expect(qualityIssues($this->root))->toEqualCanonicalizing(['title_case tr/demo.label', 'title_case en/demo.label']);

    LangFixture::cleanup($this->root);
    $this->root = qualityFixture('label', [
        'tr' => 'Dil Seçimi ve Bölge', 'en' => 'Save Changes to the Site', 'de' => 'Änderungen speichern', 'fr' => 'Enregistrer', 'nl' => 'Opslaan',
    ]);

    expect(qualityIssues($this->root))->toBe([]);
});

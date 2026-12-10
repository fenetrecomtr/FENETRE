<?php

use App\Services\Ops\Deploy\PackageBuilder;
use App\Services\Ops\Deploy\PackageFilter;
use App\Services\Ops\Hygiene\HygieneAuditor;
use Tests\Support\OpsDeployFixtures;

beforeEach(function () {
    $this->work = OpsDeployFixtures::directory();
});

afterEach(fn () => OpsDeployFixtures::cleanup($this->work));

it('passes on the real project tree', function () {
    $this->artisan('project:hygiene')->assertSuccessful();
});

it('reports stray markdown, management directories, dead files and secrets in .env.example', function () {
    file_put_contents($this->work.'/README.md', 'ok');
    file_put_contents($this->work.'/NOTES.md', 'stray');
    file_put_contents($this->work.'/app.php.bak', 'old');
    mkdir($this->work.'/docs');
    file_put_contents($this->work.'/.env.example', "APP_KEY=base64:abc\nDB_PASSWORD=\nSTRIPE_SECRET_KEY=sk_live_x\nMAIL_PASSWORD=null\n");
    file_put_contents($this->work.'/.gitignore', '');
    file_put_contents($this->work.'/.gitattributes', "/legacy export-ignore\n");

    $rules = collect((new HygieneAuditor(new PackageBuilder(new PackageFilter)))->auditSource($this->work))->mapWithKeys(fn ($finding): array => [$finding->rule.':'.$finding->subject => true]);

    expect($rules)->toHaveKeys([
        'stray_markdown:NOTES.md', 'forbidden_directory:docs', 'dead_file:app.php.bak',
        'env_example_secret:APP_KEY', 'env_example_secret:STRIPE_SECRET_KEY', 'gitignore_missing:.env',
        'export_ignore_missing:tests', 'export_ignore_extra:legacy',
    ])->not->toHaveKey('stray_markdown:README.md')->not->toHaveKey('env_example_secret:DB_PASSWORD')->not->toHaveKey('env_example_secret:MAIL_PASSWORD');

    $this->artisan('project:hygiene', ['--root' => $this->work])->assertFailed();
});

it('emits machine readable findings with --json', function () {
    file_put_contents($this->work.'/STRAY.md', 'x');

    $this->artisan('project:hygiene', ['--root' => $this->work, '--json' => true])
        ->expectsOutputToContain('"rule":"stray_markdown"')
        ->assertFailed();
});

it('audits a built package: forbidden paths fail and required paths must exist', function () {
    $source = $this->work.'/src';
    mkdir($source);
    OpsDeployFixtures::projectSource($source);
    is_dir($source.'/bootstrap') || mkdir($source.'/bootstrap', 0o755, true);
    file_put_contents($source.'/bootstrap/app.php', '<?php');
    foreach (['tr', 'en', 'de', 'fr', 'nl'] as $locale) {
        @mkdir($source.'/lang/'.$locale, 0o755, true);
        file_put_contents($source.'/lang/'.$locale.'/app.php', '<?php');
    }

    $builder = new PackageBuilder(new PackageFilter);
    $archive = $builder->build($source, $this->work.'/out', '1.0.0')['archive'];

    expect((new HygieneAuditor($builder))->auditPackage($archive))->toBe([]);
    $this->artisan('project:hygiene', ['--package' => $archive])->assertSuccessful();

    // Zorunlu yol eksik: public/build/manifest.json çıkarılmış paket.
    unlink($source.'/public/build/manifest.json');
    $broken = $builder->build($source, $this->work.'/out2', '1.0.0')['archive'];

    $subjects = array_map(fn ($finding): string => $finding->rule.':'.$finding->subject, (new HygieneAuditor($builder))->auditPackage($broken));
    expect($subjects)->toContain('package_missing:public/build/manifest.json');
});

it('fails cleanly when the package file does not exist', function () {
    $this->artisan('project:hygiene', ['--package' => $this->work.'/nope.tar.gz'])->assertFailed();
});

it('flags an unknown entry in the project root and ignores the known ones', function () {
    foreach (['artisan', 'composer.json', '.env.example', '.gitignore', 'README.md', 'package.json'] as $known) {
        file_put_contents($this->work.'/'.$known, 'x');
    }
    mkdir($this->work.'/app');
    file_put_contents($this->work.'/"', 'stray junk');
    file_put_contents($this->work.'/scratch.txt', 'x');

    $subjects = collect((new HygieneAuditor(new PackageBuilder(new PackageFilter)))->auditSource($this->work))
        ->filter(fn ($finding): bool => $finding->rule === 'unknown_root_entry')->pluck('subject')->sort()->values()->all();

    expect($subjects)->toBe(['"', 'scratch.txt']);
});

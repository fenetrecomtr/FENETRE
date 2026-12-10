<?php

use App\Filament\Exports\ActivityExporter;
use App\Filament\Resources\Cms\Forms\FormSubmissionExporter;
use App\Models\Cms\FormSubmission;
use App\Models\User;

/**
 * Dışa aktarma çıktısı elektronik tabloda açılır: `=`, `+`, `-`, `@` ile başlayan kullanıcı verisi formül sayılmasın diye
 * metin sütunlarında `preventFormulaInjection` zorunludur. Bu testler değeri kaybetmeden başına kesme işareti eklendiğini kilitler.
 */
beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

it('neutralizes spreadsheet formulas in form submission exports', function () {
    $submission = FormSubmission::factory()->create([
        'name' => '=HYPERLINK("http://x")',
        'subject' => '@SUM(1+1)',
        'message' => '+cmd|calc',
    ]);

    $row = FormSubmissionExporter::test()->export($submission);

    expect($row)->toContain('\'=HYPERLINK("http://x")', '\'@SUM(1+1)', '\'+cmd|calc')
        ->and($row)->not->toContain('=HYPERLINK("http://x")', '@SUM(1+1)', '+cmd|calc');
});

it('neutralizes spreadsheet formulas in activity log exports', function () {
    $activity = activity()->log('=1+1');

    $row = ActivityExporter::test()->export($activity);

    expect($row)->toContain('\'=1+1')
        ->and($row)->not->toContain('=1+1');
});

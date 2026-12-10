<?php

use App\Filament\Exports\CustomerExporter;
use App\Filament\Imports\CustomerImporter;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\RelationManagers\ActivitiesRelationManager as CustomerActivities;
use App\Filament\Resources\Modules\RelationManagers\ActivitiesRelationManager as ModuleActivities;
use App\Filament\Resources\Plans\RelationManagers\ActivitiesRelationManager as PlanActivities;
use App\Filament\Resources\Users\RelationManagers\ActivitiesRelationManager as UserActivities;
use App\Models\Customer;
use App\Models\SeoTextFile;
use App\Models\User;
use App\Support\Activity\TextChangeSummary;
use App\Support\Activity\TransferAudit;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Imports\Models\Import;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

it('summarizes a text change as a line diff and fixed digests, never as raw content', function () {
    $summary = TextChangeSummary::between("a\nb\nc", "a\nc\nd\n".str_repeat('x', 300));

    expect($summary['lines_added'])->toBe(2)
        ->and($summary['lines_removed'])->toBe(1)
        ->and($summary['removed'])->toBe(['b'])
        ->and(mb_strlen($summary['added'][1]))->toBe(TextChangeSummary::MAX_LINE_LENGTH + 1)
        ->and($summary['checksum_before'])->toBe(hash('sha256', "a\nb\nc"))
        ->and($summary['checksum_after'])->toHaveLength(64);
});

it('caps the number of sample lines in a change summary', function () {
    $summary = TextChangeSummary::between('', implode("\n", range(1, 50)));

    expect($summary['lines_added'])->toBe(50)->and($summary['added'])->toHaveCount(TextChangeSummary::MAX_SAMPLE_LINES);
});

it('records SEO text file content changes in the activity log with a diff', function () {
    $this->actingAs($user = User::factory()->owner()->create());
    $file = SeoTextFile::where('path', 'robots.txt')->firstOrFail();

    $file->update(['content_after' => "Disallow: /private\nDisallow: /secret"]);

    $log = Activity::where('log_name', 'seo')->where('event', 'content_changed')->latest('id')->firstOrFail();

    expect($log->causer_id)->toBe($user->id)
        ->and($log->subject_id)->toBe($file->id)
        ->and($log->getProperty('path'))->toBe('robots.txt')
        ->and($log->getProperty('version'))->toBe($file->version)
        ->and($log->getProperty('diff')['after']['lines_added'])->toBe(2)
        ->and($log->getProperty('diff')['after']['added'])->toBe(['Disallow: /private', 'Disallow: /secret'])
        ->and($log->getProperty('diff'))->not->toHaveKey('before');
});

it('does not log a content change when only the mode changes', function () {
    $file = SeoTextFile::where('path', 'robots.txt')->firstOrFail();
    $before = Activity::where('event', 'content_changed')->count();

    $file->update(['is_enabled' => ! $file->is_enabled]);

    expect(Activity::where('event', 'content_changed')->count())->toBe($before);
});

it('shows record activity only to users who may view the activity log', function (string $manager) {
    $this->actingAs(User::factory()->owner()->create());
    expect($manager::canViewForRecord(new Customer, 'page'))->toBeTrue();

    $this->actingAs(User::factory()->editor()->create());
    expect($manager::canViewForRecord(new Customer, 'page'))->toBeFalse();
})->with([CustomerActivities::class, PlanActivities::class, ModuleActivities::class, UserActivities::class]);

it('lists the activity of a record read-only', function () {
    $this->actingAs(User::factory()->owner()->create());
    $customer = Customer::create(['type' => 'organization', 'name' => 'Örnek A.Ş.', 'locale' => 'tr']);

    $manager = Livewire::test(CustomerActivities::class, [
        'ownerRecord' => $customer,
        'pageClass' => EditCustomer::class,
    ]);

    $manager->assertSuccessful()->assertCountTableRecords(1);
    expect((new CustomerActivities)->isReadOnly())->toBeTrue();
});

it('audits a finished customer export without personal data', function () {
    // Dışa aktaran kullanıcının e-postası bilinen bir değerdir; denetim kaydının özelliklerine hiçbir biçimde sızmamalıdır.
    $user = User::factory()->support()->create(['email' => 'denetim@example.com']);
    $export = Export::create(['user_id' => $user->id, 'exporter' => CustomerExporter::class, 'file_disk' => 'local', 'file_name' => 'export-1', 'total_rows' => 12, 'successful_rows' => 11]);

    CustomerExporter::getCompletedNotificationBody($export);

    $log = Activity::where('event', 'customers_exported')->firstOrFail();

    expect($log->log_name)->toBe('security')
        ->and($log->causer_id)->toBe($user->id)
        ->and($log->getProperty('rows'))->toBe(12)
        ->and($log->getProperty('rows_exported'))->toBe(11)
        ->and($log->getProperty('filters'))->toBe([])
        ->and(json_encode($log->properties))->not->toContain('denetim@example.com')->not->toContain('@');
});

it('audits a finished customer import and credits the importing user', function () {
    $user = User::factory()->admin()->create();
    $import = Import::create(['user_id' => $user->id, 'importer' => CustomerImporter::class, 'file_name' => 'c.csv', 'file_path' => 'x', 'total_rows' => 5, 'successful_rows' => 5]);

    CustomerImporter::getCompletedNotificationBody($import);

    $log = Activity::where('event', 'customers_imported')->firstOrFail();

    expect($log->causer_id)->toBe($user->id)->and($log->getProperty('rows_imported'))->toBe(5);
});

it('attributes an imported customer row to the importing user instead of the system', function () {
    $user = User::factory()->admin()->create();
    $import = Import::create(['user_id' => $user->id, 'importer' => CustomerImporter::class, 'file_name' => 'c.csv', 'file_path' => 'x', 'total_rows' => 1, 'successful_rows' => 0]);

    TransferAudit::asCauser($import, fn () => Customer::create(['type' => 'organization', 'name' => 'İçe Aktarılan', 'locale' => 'tr']));

    expect(Activity::where('log_name', 'customers')->where('event', 'created')->latest('id')->first()->causer_id)->toBe($user->id);
});

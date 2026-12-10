<?php

use App\Filament\Resources\Cms\Forms\Pages\ViewFormSubmission;
use App\Models\Cms\FormSubmission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

/*
| Kişisel veriyi silme eylemi: kayıt önce yumuşak silinir, ardından `forceDelete` yetenek denetimiyle kalıcı silinir;
| silme izni olmayan rol eylemi göremez.
*/

it('erases a submission permanently through soft delete and the force delete ability', function () {
    $this->actingAs(User::factory()->admin()->create());
    session(['sudo_confirmed_at' => now()->getTimestamp()]);
    $submission = FormSubmission::factory()->create();

    Livewire::test(ViewFormSubmission::class, ['record' => $submission->public_id])
        ->callAction('erase');

    expect(FormSubmission::withTrashed()->whereKey($submission->getKey())->exists())->toBeFalse();
});

it('denies the erase ability to a role without the delete permission', function () {
    $submission = FormSubmission::factory()->create();

    expect(Gate::forUser(User::factory()->viewer()->create())->allows('delete', $submission))->toBeFalse();
});

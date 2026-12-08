<?php

use App\Models\User;

it('opens every resource page for an active admin', function (string $path) {
    $this->actingAs(User::factory()->owner()->create());

    $this->get($path)->assertOk();
})->with(['/admin/customers', '/admin/customers/create', '/admin/plans', '/admin/plans/create', '/admin/modules', '/admin/modules/create']);

<?php

use App\Notifications\Comms\CatalogNotification;
use App\Notifications\Users\AccountLocked;
use App\Notifications\Users\EmailChanged;
use App\Notifications\Users\LoginAlert;
use App\Notifications\Users\MfaResetNotice;
use App\Notifications\Users\NewDeviceLogin;
use App\Notifications\Users\PasswordResetByAdmin;
use App\Notifications\Users\UserInvitation;

it('keeps every user notification on the shared catalog pipeline', function (string $class, array $args) {
    expect(new $class(...$args))->toBeInstanceOf(CatalogNotification::class);
})->with([
    [UserInvitation::class, ['t']],
    [PasswordResetByAdmin::class, ['t']],
    [MfaResetNotice::class, []],
    [NewDeviceLogin::class, ['203.0.113.7', 'Browser']],
    [LoginAlert::class, ['Ada']],
    [AccountLocked::class, []],
    [EmailChanged::class, []],
]);

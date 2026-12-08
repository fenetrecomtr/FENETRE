<?php

return [
    'sudo' => [
        'title' => 'Confirm Your Password',
        'description' => 'This action is sensitive. Enter your password again to continue; the confirmation stays valid for a short time.',
        'confirm' => 'Confirm',
        'password' => 'Password',
        'helper' => 'Sensitive actions require you to enter your password again.',
        'required' => 'You must confirm your password again for this action.',
        'failed' => 'The password could not be verified.',
        'confirmed' => 'Password confirmed.',
    ],
    'mail' => [
        'greeting' => 'Hello :name,',
        'invitation' => [
            'subject' => 'You have been invited to the :brand admin panel',
            'intro' => 'An account with the :role role has been created for you on the :brand admin panel. Set your password to start using it.',
            'action' => 'Set My Password',
            'expires' => 'This link is valid for :hours hours and can be used only once.',
            'ignore' => 'If you were not expecting this invitation, you can ignore this email.',
        ],
        'reset' => [
            'subject' => ':brand password reset link',
            'intro' => 'An administrator started a password reset for your account. Set your new password using the link below.',
            'action' => 'Reset My Password',
            'expires' => 'This link is valid for :minutes minutes and can be used only once.',
            'ignore' => 'If you were not expecting this, please contact your administrator.',
        ],
        'mfa_reset' => [
            'subject' => 'MFA was reset for your :brand account',
            'intro' => 'An administrator reset the multi-factor authentication (MFA) of your account. You will be asked to set up MFA again at your next sign-in.',
            'warning' => 'If you were not expecting this, change your password and tell your administrator right away.',
        ],
        'locked' => [
            'subject' => 'Your account has been temporarily locked',
            'intro' => 'Your account was temporarily locked because of many failed sign-in attempts. If those attempts were yours, you can try again when the lock expires; if you do not want to wait, unlock the account right away with the link below.',
            'action' => 'Unlock Account',
            'expires' => 'This link is valid for :minutes minutes.',
            'warning' => 'If you did not make these attempts, change your password after unlocking and tell your administrator.',
        ],
        'email_changed' => [
            'subject' => 'The email address of your :brand account was changed',
            'intro' => 'The email address linked to your account was changed. This message is sent to your previous address for your information.',
            'warning' => 'If you did not make this change, tell your administrator immediately.',
        ],
        'new_device' => [
            'subject' => 'New sign-in to your :brand account',
            'intro' => 'Your account was just signed in to from a device or browser we have not seen before.',
            'details' => 'IP address: :ip — Browser: :agent',
            'warning' => 'If this was not you, change your password immediately and tell your administrator.',
        ],
    ],
    'unlock' => [
        'title' => 'Unlock Account',
        'description' => 'Confirm to unlock your account. Afterwards you can sign in normally from the sign-in page.',
        'confirm' => 'Unlock Account',
    ],
    'alert' => [
        'title' => 'Failed sign-in attempts on an account',
        'subject' => ':brand security alert',
        'body' => 'There were many failed sign-in attempts on the account “:name”, and it has been temporarily locked.',
    ],
];

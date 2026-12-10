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
    'unlock' => [
        'title' => 'Unlock Account',
        'description' => 'Confirm to unlock your account. Afterwards you can sign in normally from the sign-in page.',
        'confirm' => 'Unlock Account',
    ],
];

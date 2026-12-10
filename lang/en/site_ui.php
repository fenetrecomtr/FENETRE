<?php

/*
| Genel site formları: alan etiketleri, doğrulama ve hata iletileri. İçerik (sayfa/yazı) çevirileri veritabanındadır.
*/

return [
    'forms' => [
        'fields' => [
            'name' => 'Full Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'company' => 'Company',
            'subject' => 'Subject',
            'message' => 'Message',
            'consent' => 'Consent',
        ],
        'errors' => [
            'token' => 'The form has expired or could not be verified. Please reload the page and try again.',
            'captcha' => 'The bot check failed. Please reload the page and try again.',
            'rate_limited' => 'Too many submissions in a short time. Please wait a moment and try again.',
        ],
        'validation' => [
            'required' => 'The :attribute field is required.',
            'email' => 'Enter a valid email address.',
            'max' => 'The :attribute field may not be longer than :max characters.',
            'min' => 'The :attribute field must be at least :min characters.',
            'accepted' => 'You must agree to continue.',
            'phone' => 'Enter a valid phone number including the country code (for example +1 …).',
        ],
    ],
];

<?php

/*
| Genel site formları (iletişim ve demo talebi): form başlıkları, düğmeler, teşekkür metinleri, bildirimler, rıza satırı ve
| iletişim bilgileri kartı etiketleri. Alan etiketleri ve doğrulama iletileri `site_ui.forms` altındadır.
| Panelde yazılan blok metinleri (başlık, giriş, teşekkür) veritabanındadır; buradakiler yalnız varsayılanlardır.
*/

return [
    'forms' => [
        'contact' => [
            'title' => 'Contact Form',
            'submit' => 'Send Message',
            'thanks_title' => 'Message Received',
            'thanks_text' => 'Your message has reached us. We will get back to you shortly.',
        ],
        'demo_request' => [
            'title' => 'Demo Request',
            'submit' => 'Request a Demo',
            'thanks_title' => 'Demo Request Received',
            'thanks_text' => 'We have received your request. Our team will contact you to schedule the demo.',
        ],
    ],
    'notices' => [
        'invalid' => 'The form has missing or invalid fields. Please correct the highlighted fields and submit again.',
        'resubmit' => 'The security check could not be completed. Your entries have been kept; please submit the form again.',
    ],
    'consent' => [
        'label' => 'I agree to the processing of my personal data in accordance with the :policy.',
        'policy' => 'Privacy Policy',
        'plain' => 'I agree to the processing of my personal data.',
    ],
    'trap' => 'Leave this field empty',
    'captcha' => [
        'noscript' => 'The bot check requires JavaScript. Enable JavaScript to submit the form.',
    ],
    'contact' => [
        'title' => 'Contact Details',
        'description' => 'Reach us by phone, WhatsApp or email, or visit us at our address.',
        'phone' => 'Phone',
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'live_support' => 'Live Support',
        'live_support_action' => 'Start Chat',
        'address' => 'Address',
        'directions' => 'Get Directions',
        'hours' => 'Business Hours',
        'closed' => 'Closed',
    ],
    'thanks' => [
        'home' => 'Back to Home',
    ],
];

<?php

/*
| Checkout flow pages: checkout form, payment link, and result page texts (public, signed-out surface).
| Field labels, validation names, and error messages live in `billing_checkout.php`.
| Headings, buttons, and labels use Title Case; sentences use normal capitalization.
*/

return [
    'page' => [
        'checkout' => [
            'title' => 'Checkout',
            'description' => 'Choose your plan, enter your billing details and complete your order on the secure payment page.',
        ],
        'pay' => [
            'title' => 'Pay for Your Order',
            'description' => 'Review your order summary and continue to the secure payment page.',
        ],
    ],

    'sections' => [
        'plan' => 'Plan and Billing Period',
        'plan_description' => 'Choose the plan, billing period and currency you want to buy.',
        'invoice' => 'Billing Details',
        'invoice_description' => 'Your invoice is issued from these details; the payment link and license details are sent to your email address.',
        'coupon' => 'Discount Coupon',
        'summary' => 'Order Summary',
        'order' => 'Order Details',
    ],

    'fields' => [
        'modules' => 'Add-On Modules',
        'invoice_type' => 'Invoice Type',
    ],

    'kinds' => [
        'individual' => 'Individual',
        'corporate' => 'Business',
    ],

    'help' => [
        'text' => 'Need help? Write to us at',
        'email' => 'Your invoice and payment link are sent to this address.',
        'tax_id' => 'Your tax number is printed on the invoice. VAT numbers of EU companies are verified.',
    ],

    'actions' => [
        'new_order' => 'Place a New Order',
        'update_summary' => 'Update Summary',
        'apply_coupon' => 'Apply Coupon',
        'continue_payment' => 'Continue to Payment',
        'pay' => 'Pay Now',
        'retry' => 'Retry Payment',
        'open_portal' => 'Go to Customer Area',
        'download_invoice' => 'Download Invoice',
    ],

    'consent' => [
        'label' => 'I have read and accept the :terms and the :privacy.',
        'terms' => 'Terms of Sale',
        'privacy' => 'Privacy Policy',
        'plain' => 'I have read and accept the terms of sale and the privacy policy.',
    ],

    'security' => [
        'closed' => 'The checkout form is closed because the security check cannot be completed right now. Please try again later.',
        'captcha_noscript' => 'JavaScript is required for the security check.',
        'trap' => 'Leave this field empty',
    ],

    'errors' => [
        'summary_title' => 'Please correct the following fields.',
    ],

    'empty' => [
        'title' => 'No Plans Available',
        'description' => 'Please try again later or contact us.',
        'pricing' => 'View Pricing',
        'contact' => 'Contact Us',
    ],

    'summary' => [
        'subtotal' => 'Subtotal',
        'discount' => 'Discount',
        'discount_coupon' => 'Discount (:code)',
        'tax' => 'VAT (:rate%)',
        'total' => 'Total',
        'coupon_applied' => 'Coupon applied: :code',
        'empty' => 'Choose a plan, billing period and currency to see your summary.',
        'secure_note' => 'Payment is taken on the provider’s secure page; your card details are never stored with us.',
        'stale' => 'The summary could not be updated. The amounts below may be out of date; update the summary again before you continue to payment.',
        'not_current' => 'Not Current',
    ],

    'order' => [
        'number' => 'Order No.',
        'date' => 'Order Date',
        'buyer' => 'Buyer',
        'email' => 'Email',
    ],

    'pay' => [
        'valid_until' => 'This link is valid until :date.',
        'reasons' => [
            'paid' => 'This order has already been paid.',
            'cancelled' => 'This order was canceled and cannot be paid.',
            'expired' => 'This order has expired. You can place a new order.',
        ],
    ],

    'result' => [
        'refreshing' => 'Waiting for the result. This page refreshes itself every few seconds.',
        'delayed' => 'The result is taking longer than expected. We will notify you by email; you can close this page.',
        'success' => [
            'title' => 'Payment Received',
            'badge' => 'Successful',
            'description' => 'Your order is complete. Your invoice and license details are below and in your email.',
        ],
        'activating' => [
            'title' => 'Setting Up Your Account',
            'badge' => 'Processing',
            'description' => 'Your payment was received. Your license and invoice will be ready in a few seconds.',
        ],
        'processing' => [
            'title' => 'Confirming Payment',
            'badge' => 'Pending',
            'description' => 'Your payment provider is confirming the transaction. Please keep this page open.',
        ],
        'failed' => [
            'title' => 'Payment Not Completed',
            'badge' => 'Failed',
            'description' => 'The payment could not be taken. You can try again with the same order or use another payment method.',
        ],
        'incomplete' => [
            'title' => 'Payment Incomplete',
            'badge' => 'Incomplete',
            'description' => 'You left the payment page before finishing. Your order is saved; you can retry the payment with the same order.',
        ],
        'abandoned' => [
            'title' => 'Payment Abandoned',
            'badge' => 'Abandoned',
            'description' => 'No payment was made. Your order is saved, and you can continue the payment whenever you are ready.',
        ],
        'expired' => [
            'title' => 'Order Expired',
            'badge' => 'Expired',
            'description' => 'The payment window for this order has passed. You can place a new order to continue.',
        ],
        'cancelled' => [
            'title' => 'Order Canceled',
            'badge' => 'Canceled',
            'description' => 'This order was canceled. You can place a new order if you like.',
        ],
        'review' => [
            'title' => 'Payment Under Review',
            'badge' => 'Under Review',
            'description' => 'Our team is reviewing the payment to verify it. We will let you know the result by email.',
        ],
    ],

    'next' => [
        'title' => 'Next Steps',
        'license_key' => 'License Key',
        'license_key_note' => 'This key is shown only once. Please save it somewhere safe now.',
        'license_emailed' => 'Your license key was sent to :email.',
        'invoice' => 'Your invoice was issued as :number.',
        'invoice_pending' => 'Your invoice is being prepared and will be sent to :email.',
        'portal' => 'You can manage your invoices, subscription and licenses in the Customer Area.',
    ],

    'link_invalid' => [
        'title' => 'Link Not Valid',
        'description' => 'This payment link is invalid or has expired.',
        'empty_title' => 'This Link Cannot Be Opened',
        'empty_description' => 'For your security, payment links expire. You can place a new order or contact us.',
    ],
];

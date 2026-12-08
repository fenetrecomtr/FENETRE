<?php

/*
| Checkout pages and the customer billing portal (public, cookie-less surface).
| Titles, buttons and table headings use Title Case; sentences use regular sentence case.
*/

return [
    'fields' => [
        'plan' => 'Plan',
        'period' => 'Billing Period',
        'currency' => 'Currency',
        'coupon' => 'Coupon Code',
        'country' => 'Country',
        'name' => 'Name or Company',
        'email' => 'Email',
        'tax_id' => 'Tax ID',
        'tax_office' => 'Tax Office',
        'city' => 'City',
        'postal_code' => 'Postal Code',
        'address' => 'Address',
        'accept_terms' => 'Terms',
    ],

    'errors' => [
        'rate_limited' => 'Too many attempts in a short time. Please wait a moment and try again.',
        'too_many_failures' => 'There have been several failed payment attempts in a row. For your security, please try again later.',
        'currency_unavailable' => 'Payments are currently unavailable in the selected currency.',
        'gateway_unavailable' => 'The payment provider cannot be reached right now. Your order has been kept; please try again in a few minutes.',
        'already_paid' => 'This order has already been paid.',
        'order_not_payable' => 'This order cannot be paid.',
        'order_expired' => 'This order has expired. Please place a new order.',
        'busy' => 'Your order is being processed. Please wait a few seconds without closing the page.',
        'price_unavailable' => 'The selected plan is not sold in this currency and billing period.',
        'price_changed' => 'The price has been updated. Please review the new summary and confirm your order again.',
        'tax_id_invalid' => 'The tax ID you entered is not valid.',
        'verification_failed' => 'The security check could not be completed. Please submit the form again.',
        'plan_unavailable' => 'The selected plan cannot be purchased.',
    ],

    'access' => [
        'conflict' => 'This email address is already registered. If it is yours, set your password with the link we sent and sign in.',
    ],

    'mail' => [
        'profile_changed_subject' => 'Your billing details were changed',
        'profile_changed_title' => 'Billing details changed',
        'profile_changed_intro' => 'The billing email or tax number on your :brand billing account was just changed.',
        'profile_changed_notice' => 'If you made this change, you can ignore this email. If you did not, please contact us immediately so we can secure your account.',
    ],

    'portal' => [
        'cancel' => 'Cancel Subscription',
        'cancel_note' => 'Reason for leaving (optional)',
        'print' => 'Print / Save as PDF',
        'flash' => [
            'cancelled' => 'Your subscription will be cancelled at the end of the current period.',
            'resumed' => 'The cancellation was undone; your subscription will keep renewing.',
            'plan_scheduled' => 'The plan change will take effect at the end of the current period.',
            'method_submitted' => 'Your payment method details were submitted. They will appear in the list once the provider confirms them.',
            'profile_saved' => 'Your billing details were updated.',
        ],
        'errors' => [
            'cannot_resume' => 'The cancellation cannot be undone for this subscription.',
            'plan_unavailable' => 'You cannot switch to the selected plan.',
        ],
    ],

];

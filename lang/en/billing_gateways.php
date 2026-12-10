<?php

return [

    'commands' => [
        'renewed' => 'Renewal run complete: :invoiced invoiced, :charged charges started, :past_due subscriptions marked past due, :ended subscriptions ended, :trials trials expired.',
        'dunning' => 'Dunning run complete: :retried retries, :notices final notices, :suspended suspensions, :cancelled cancellations.',
        'reminders' => ':count reminder sent.|:count reminders sent.',
        'reconciled' => 'Reconciliation complete: :synced payments checked with the provider, :fulfilled orders queued for fulfillment again, :refunds pending refunds resent.',
        'ledger_reconciled' => 'Ledger reconciliation complete: :checked customer/currency pairs checked, :drifted with a drift.',
        'pruned' => 'Cleared the payload of :count payment event.|Cleared the payload of :count payment events.',
        'invoice_pdfs' => 'Invoice PDFs generated: :generated; failed: :failed.',
    ],

    'checkout' => [
        /* Ödeme sayfasında kalem adı bulunamadığında gösterilen satır adı. */
        'fallback_item' => 'Order',
    ],

    'config' => [
        'ok' => 'Payment configuration is valid.',
        'unavailable' => 'The “:gateway” payment driver is not available in this environment.',
        'missing' => 'Required setting for “:gateway” is missing: :key',
        'turnstile_missing' => 'Bot protection (Turnstile) is required but its site key or secret key is not configured; the checkout form stays closed.',
        'legal_missing' => 'No :document link for locale :locale: publish the page in the panel or set the environment address.',
        'documents' => [
            'terms' => 'terms',
            'privacy' => 'privacy',
        ],
        'redirect_origin_missing' => 'The redirect origin of the “:gateway” payment page cannot be derived; the security policy would block payment. Set the redirect origin.',
    ],

];

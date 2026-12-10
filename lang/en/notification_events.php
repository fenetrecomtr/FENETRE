<?php

/*
| Bildirim olayı varsayılan metinleri: etiket, konu, e-posta gövdesi (Markdown) ve kısa metin (panel bildirimi / SMS).
| Yer tutucular `{{ yol }}` biçimindedir; kullanılabilir değişkenler `App\Enums\Comms\NotificationEvent` kataloğundadır.
| Yardımcılar: `{{ date:yol }}`, `{{ datetime:yol }}`, `{{ money:yol }}`.
*/

return [

    'actions' => [
        'open' => 'View Details',
        'set_password' => 'Set My Password',
        'reset_password' => 'Reset My Password',
        'unlock' => 'Unlock Account',
        'update_payment' => 'Update Payment Method',
        'view_ticket' => 'View Ticket',
        'renew' => 'Renew License',
        'rate' => 'Rate Support',
    ],

    'user' => [
        'invited' => [
            'label' => 'Admin Invitation',
            'subject' => 'You have been invited to the {{ brand.name }} admin panel',
            'body' => "An account with the {{ role }} role has been created for you on the {{ brand.name }} admin panel. Set your password to start using it.\n\nThis link is valid for {{ expires_hours }} hours and can be used only once. If you were not expecting this invitation, you can ignore this email.",
        ],
        'password_reset_by_admin' => [
            'label' => 'Admin-Initiated Password Reset',
            'subject' => 'Your {{ brand.name }} password reset link',
            'body' => "An administrator has started a password reset for your account. Set your new password using the link below.\n\nThis link is valid for {{ expires_minutes }} minutes and can be used only once. If you were not expecting this, please contact your administrator.",
        ],
        'mfa_reset' => [
            'label' => 'MFA Reset',
            'subject' => 'MFA for your {{ brand.name }} account was reset',
            'body' => "An administrator has reset the multi-factor authentication (MFA) for your account. You will be asked to set up MFA again the next time you sign in.\n\nIf you were not expecting this, change your password and notify your administrator immediately.",
        ],
        'login_new_device' => [
            'label' => 'Sign-In From New Device',
            'subject' => 'New sign-in to your {{ brand.name }} account',
            'body' => "Your account was just used from a device or browser that was not previously known.\n\nIP address: {{ ip }} — Browser: {{ agent }}\n\nIf this was not you, change your password right away and notify your administrator.",
            'short' => 'New sign-in to your account from a new device (IP address: {{ ip }}).',
        ],
        'login_alert' => [
            'label' => 'Failed Sign-In Alert',
            'subject' => '{{ brand.name }} security alert',
            'body' => 'There were many failed sign-in attempts on the account “{{ target_name }}”, and it has been temporarily locked.',
            'short' => 'Many failed sign-in attempts on the account “{{ target_name }}”; it has been temporarily locked.',
        ],
        'locked' => [
            'label' => 'Account Locked',
            'subject' => 'An account was locked after failed sign-ins',
            'body' => 'The account “{{ target_name }}” was temporarily locked after many failed sign-in attempts. You can review the attempts in the user activity log.',
            'short' => 'The account “{{ target_name }}” was temporarily locked after failed sign-ins.',
        ],
        'account_locked' => [
            'label' => 'Your Account Was Locked',
            'subject' => 'Your account has been temporarily locked',
            'body' => "Your account has been temporarily locked because of many failed sign-in attempts. If these attempts were yours, you can try again once the lock expires; if you do not want to wait, you can unlock the account right away using the link below.\n\nThis link is valid for {{ unlock_minutes }} minutes. If you did not make these attempts, change your password after unlocking and notify your administrator.",
        ],
        'email_changed' => [
            'label' => 'Email Address Changed',
            'subject' => 'The email address of your {{ brand.name }} account was changed',
            'body' => "The email address linked to your account has been changed. This message is sent to your previous address for your information.\n\nIf you did not make this change, notify your administrator immediately.",
        ],
    ],

    'security' => [
        'sentinel_tamper' => [
            'label' => 'System Account Tampering',
            'subject' => 'Critical: tampering with the protected system account detected',
            'body' => 'An unauthorized change or an integrity violation was detected on the protected system account. Review the activity log in the admin panel immediately and verify all access credentials.',
            'short' => 'Critical: tampering with the protected system account detected. Review the activity log now.',
        ],
    ],

    'license' => [
        'issued' => [
            'label' => 'License Issued',
            'subject' => 'Your license is ready',
            'body' => "Your {{ plan.name }} license has been issued for {{ customer.name }}. License key hint: {{ license.hint }}. Your license is valid until {{ date:license.expires_at }}.\n\nYou can view the license details and setup steps in your account.",
        ],
        'activated' => [
            'label' => 'License Activated',
            'subject' => 'Your license has been activated',
            'body' => "The license ({{ license.hint }}) of {{ customer.name }} has been activated on {{ installation.domain }}.\n\nIf you did not do this, please contact us.",
        ],
        'expiring' => [
            'label' => 'License Expiring',
            'subject' => 'Your license expires in {{ days:license.days_left }}',
            'body' => "The {{ plan.name }} license ({{ license.hint }}) for {{ customer.name }} expires on {{ date:license.expires_at }}, which is in {{ days:license.days_left }}.\n\nRenew the license before it expires to avoid any interruption.",
            'short' => 'The license ({{ license.hint }}) of {{ customer.name }} expires in {{ days:license.days_left }}.',
        ],
        'expired' => [
            'label' => 'License Expired',
            'subject' => 'Your license has expired',
            'body' => "The {{ plan.name }} license ({{ license.hint }}) for {{ customer.name }} expired on {{ date:license.expires_at }}.\n\nRenew the license to keep the service running without interruption.",
            'short' => 'The license ({{ license.hint }}) of {{ customer.name }} has expired.',
        ],
        'suspended' => [
            'label' => 'License Suspended',
            'subject' => 'Your license has been suspended',
            'body' => "The license ({{ license.hint }}) of {{ customer.name }} has been suspended. Reason: {{ reason }}\n\nPlease contact us so we can resolve this.",
            'short' => 'The license ({{ license.hint }}) of {{ customer.name }} was suspended: {{ reason }}',
        ],
        'revoked' => [
            'label' => 'License Revoked',
            'subject' => 'Your license has been revoked',
            'body' => "The license ({{ license.hint }}) of {{ customer.name }} has been revoked. Reason: {{ reason }}\n\nIf you believe this is a mistake, please contact us.",
            'short' => 'The license ({{ license.hint }}) of {{ customer.name }} was revoked: {{ reason }}',
        ],
        'domain_conflict' => [
            'label' => 'License Domain Conflict',
            'subject' => 'Domain conflict on a license',
            'body' => 'The license ({{ license.hint }}) of {{ customer.name }} appears to be used in more than one place; conflicting domain: {{ domain }}. Review the activations and restrict the license if necessary.',
            'short' => 'Domain conflict on the license ({{ license.hint }}) of {{ customer.name }}: {{ domain }}',
        ],
        'activation_limit_reached' => [
            'label' => 'Activation Limit Reached',
            'subject' => 'The license activation limit was reached',
            'body' => 'The license ({{ license.hint }}) of {{ customer.name }} has reached all {{ limit }} permitted activations. To use it on a new domain, remove an existing activation or upgrade your license.',
            'short' => 'The license ({{ license.hint }}) of {{ customer.name }} reached its activation limit ({{ limit }}).',
        ],
        'module_requested' => [
            'label' => 'Module Request',
            'subject' => 'New module request: {{ module.name }}',
            'body' => '{{ customer.name }} has requested the “{{ module.name }}” module for the installation at {{ installation.domain }}. Review the request and approve or decline it.',
            'short' => '{{ customer.name }} requested the “{{ module.name }}” module ({{ installation.domain }}).',
        ],
        'module_granted' => [
            'label' => 'Module Granted',
            'subject' => 'The “{{ module.name }}” module was added to your license',
            'body' => 'The “{{ module.name }}” module has been added to the license ({{ license.hint }}) of {{ customer.name }}. The module is enabled automatically at your installation’s next license check.',
        ],
        'check_failure_spike' => [
            'label' => 'License Check Failure Spike',
            'subject' => 'Spike in license check failures',
            'body' => 'In the last {{ window_minutes }} minutes, {{ failure_rate }}% of license check requests failed. Review the license check log and the signing key.',
            'short' => 'License check failures spiked: {{ failure_rate }}% in the last {{ window_minutes }} minutes.',
        ],
    ],

    'release' => [
        'published' => [
            'label' => 'Release Published',
            'subject' => 'New release available: {{ release.version }}',
            'body' => "Version {{ release.version }} ({{ release.channel }} channel) has been released.\n\n{{ release.notes }}\n\nYou can start the update from the update page in your admin panel.",
            'short' => 'Version {{ release.version }} ({{ release.channel }}) has been released.',
        ],
        'withdrawn' => [
            'label' => 'Release Withdrawn',
            'subject' => 'Version {{ release.version }} was withdrawn',
            'body' => "Version {{ release.version }} has been withdrawn. Reason: {{ reason }}\n\nIf you have not installed it yet, do not install it; if you have, wait for the next fix release.",
            'short' => 'Version {{ release.version }} was withdrawn: {{ reason }}',
        ],
    ],

    'signing_key' => [
        'check_failed' => [
            'label' => 'Signing Key Check Failed',
            'subject' => 'Critical: signing key check failed',
            'body' => 'The check of the signing key ({{ key.fingerprint }}) failed: {{ reason }}. Signing of update packages and license responses may be affected; review key management immediately.',
            'short' => 'Critical: signing key ({{ key.fingerprint }}) check failed: {{ reason }}',
        ],
        'rotation_due' => [
            'label' => 'Signing Key Rotation Due',
            'subject' => 'The signing key needs to be rotated',
            'body' => 'The signing key ({{ key.fingerprint }}) has been in use for {{ days:key_age_days }}, so its scheduled rotation is due. Rotate the key on time to avoid any disruption.',
            'short' => 'The signing key ({{ key.fingerprint }}) has been in use for {{ days:key_age_days }}; rotation is due.',
        ],
    ],

    'payment' => [
        'succeeded' => [
            'label' => 'Payment Received',
            'subject' => 'We received your payment',
            'body' => "Your payment of {{ money:payment.amount }} was received successfully. Order number: {{ order.number }}, invoice number: {{ invoice.number }}.\n\nYou can find your invoice and payment details in your account. Thank you.",
        ],
        'failed' => [
            'label' => 'Payment Failed',
            'subject' => 'Your payment could not be completed',
            'body' => "The payment of {{ money:payment.amount }} for {{ customer.name }} could not be completed. Reason: {{ reason }}\n\nPlease check the payment method and try again.",
            'short' => 'Payment of {{ money:payment.amount }} for {{ customer.name }} failed: {{ reason }}',
        ],
        'refunded' => [
            'label' => 'Payment Refunded',
            'subject' => 'Your payment was refunded',
            'body' => "The payment of {{ money:payment.amount }} for invoice {{ invoice.number }} of {{ customer.name }} has been refunded.\n\nDepending on your bank, the refund may take a few business days to appear in your account.",
            'short' => '{{ money:payment.amount }} for invoice {{ invoice.number }} was refunded ({{ customer.name }}).',
        ],
        'webhook_invalid' => [
            'label' => 'Invalid Payment Notification',
            'subject' => 'Invalid signed notification from the payment provider',
            'body' => 'The signature of a payment notification from {{ provider }} could not be verified and the request was rejected. This may be an attack attempt or a misconfigured webhook key; check the payment settings.',
            'short' => 'The signature of a {{ provider }} notification could not be verified; it was rejected.',
        ],
        'mismatch' => [
            'label' => 'Payment Amount Mismatch',
            'subject' => 'Critical: payment amount or currency mismatch',
            'body' => 'The payment from {{ provider }} does not match order {{ order.number }}. Expected: {{ expected_amount }}, received: {{ received_amount }}. The order was not fulfilled automatically; review the payment manually.',
            'short' => 'Critical: amount mismatch on order {{ order.number }} (expected {{ expected_amount }}, received {{ received_amount }}).',
        ],
        'ledger_drift' => [
            'label' => 'Ledger Balance Drift',
            'subject' => 'Critical: customer ledger balance does not match the documents',
            'body' => 'The {{ currency }} ledger balance of {{ customer.name }} does not match the receivable computed from the documents. Expected: {{ expected_amount }}, in the ledger: {{ actual_amount }}, drift: {{ drift }}. No automatic correction was made; review the ledger entries and the related documents.',
            'short' => 'Critical: ledger drift for {{ customer.name }} (expected {{ expected_amount }}, in the ledger {{ actual_amount }}, drift {{ drift }}).',
        ],
    ],

    'subscription' => [
        'renewal_upcoming' => [
            'label' => 'Renewal Coming Up',
            'subject' => 'Your subscription renews soon',
            'body' => "The {{ plan.name }} subscription for {{ customer.name }} will renew on {{ date:subscription.renews_at }} for {{ money:payment.amount }}.\n\nMake sure your payment method is up to date; you can manage the subscription in your account.",
        ],
        'trial_ending' => [
            'label' => 'Trial Ending',
            'subject' => 'Your trial ends soon',
            'body' => "The {{ plan.name }} trial for {{ customer.name }} ends on {{ date:subscription.trial_ends_at }}. When it ends, the subscription does not renew automatically and your access to the service closes.\n\nTo continue without interruption, purchase a plan from your account before the end date.",
        ],
        'renewal_failed' => [
            'label' => 'Renewal Failed',
            'subject' => 'Your subscription could not be renewed',
            'body' => "The {{ plan.name }} subscription for {{ customer.name }} could not be renewed; the payment of {{ money:payment.amount }} was not collected. Reason: {{ reason }}\n\nUpdate the payment method to avoid an interruption of the service.",
            'short' => 'The {{ plan.name }} subscription for {{ customer.name }} could not be renewed: {{ reason }}',
        ],
        'renewed' => [
            'label' => 'Subscription Renewed',
            'subject' => 'Your subscription has been renewed',
            'body' => 'The {{ plan.name }} subscription for {{ customer.name }} has been renewed and {{ money:payment.amount }} was charged. The next renewal date is {{ date:subscription.renews_at }}.',
        ],
        'cancelled' => [
            'label' => 'Subscription Cancelled',
            'subject' => 'Your subscription was cancelled',
            'body' => "The {{ plan.name }} subscription for {{ customer.name }} has been cancelled and will end on {{ date:subscription.ends_at }}.\n\nIf you change your mind, you can restart the subscription before the end date.",
            'short' => 'The {{ plan.name }} subscription for {{ customer.name }} was cancelled; it ends on {{ date:subscription.ends_at }}.',
        ],
    ],

    'billing' => [
        'invoice_issued' => [
            'label' => 'Invoice Issued',
            'subject' => 'Your invoice {{ invoice.number }} is ready',
            'body' => "Invoice {{ invoice.number }} has been issued to {{ customer.name }}. Amount: {{ money:invoice.total }}, due date: {{ date:invoice.due_at }}.\n\nYou can view and download the invoice in your account.",
        ],
        'invoice_overdue' => [
            'label' => 'Invoice Overdue',
            'subject' => 'Invoice {{ invoice.number }} is overdue',
            'body' => "Invoice {{ invoice.number }} ({{ money:invoice.total }}) issued to {{ customer.name }} was due on {{ date:invoice.due_at }} and the payment has not been received yet.\n\nPlease complete the payment as soon as possible to avoid any disruption of the service.",
            'short' => 'Invoice {{ invoice.number }} is overdue ({{ customer.name }}, {{ money:invoice.total }}).',
        ],
    ],

    'support' => [
        'ticket_received' => [
            'label' => 'Ticket Received',
            'subject' => 'We received your support request (#{{ ticket.number }})',
            'body' => "We have received your support request “{{ ticket.subject }}”. Your ticket number is {{ ticket.number }}.\n\nOur team will get back to you shortly. You can reply to this email to add more information to your request.",
        ],
        'ticket_lookup' => [
            'label' => 'Support Request Lookup Link',
            'subject' => 'Your link to your support requests',
            'body' => "Use the link below to view your support requests. The link is valid for a limited time and was sent only to your address.\n\nIf you did not make this request, you can ignore this email.",
        ],
        'ticket_created' => [
            'label' => 'New Support Ticket',
            'subject' => 'New support ticket: #{{ ticket.number }}',
            'short' => '{{ customer.name }} opened a new ticket: #{{ ticket.number }} — {{ ticket.subject }}',
        ],
        'ticket_assigned' => [
            'label' => 'Ticket Assigned',
            'subject' => 'A support ticket was assigned to you: #{{ ticket.number }}',
            'body' => 'Ticket #{{ ticket.number }} “{{ ticket.subject }}” was assigned to you by {{ assigned_by }}.',
            'short' => 'Ticket #{{ ticket.number }} was assigned to you ({{ assigned_by }}).',
        ],
        'ticket_replied_staff' => [
            'label' => 'Ticket Answered',
            'subject' => 'Your support request has a new reply (#{{ ticket.number }})',
            'body' => "{{ agent.name }} replied to your request “{{ ticket.subject }}”:\n\n> {{ reply.excerpt }}\n\nUse the link below to see the full reply and respond, or simply reply to this email.",
        ],
        'ticket_replied_customer' => [
            'label' => 'Customer Reply',
            'subject' => 'Customer reply on ticket #{{ ticket.number }}',
            'short' => '{{ customer.name }} replied to ticket #{{ ticket.number }}: {{ ticket.subject }}',
        ],
        'ticket_sla_warning' => [
            'label' => 'SLA Warning',
            'subject' => 'SLA deadline approaching: #{{ ticket.number }}',
            'body' => 'The SLA target for ticket #{{ ticket.number }} “{{ ticket.subject }}” runs out on {{ datetime:sla.due_at }}. Handle the ticket first to prevent a breach.',
            'short' => 'The SLA target of ticket #{{ ticket.number }} runs out on {{ datetime:sla.due_at }}.',
        ],
        'ticket_sla_breached' => [
            'label' => 'SLA Breached',
            'subject' => 'Critical: SLA breached: #{{ ticket.number }}',
            'body' => 'The SLA target ({{ datetime:sla.due_at }}) for ticket #{{ ticket.number }} “{{ ticket.subject }}” has been exceeded. Handle the ticket immediately and escalate if necessary.',
            'short' => 'Critical: the SLA target ({{ datetime:sla.due_at }}) of ticket #{{ ticket.number }} was exceeded.',
        ],
        'ticket_resolved' => [
            'label' => 'Ticket Resolved',
            'subject' => 'Your support request was resolved (#{{ ticket.number }})',
            'body' => "Your request “{{ ticket.subject }}” has been marked as resolved.\n\nIf the problem persists, you can reopen it by replying to the ticket.",
        ],
        'csat_request' => [
            'label' => 'Satisfaction Survey',
            'subject' => 'How was the support you received?',
            'body' => 'Your request #{{ ticket.number }} “{{ ticket.subject }}” has been resolved. Rating the service takes just a few seconds, and your feedback helps us improve our support.',
        ],
    ],

    'monitoring' => [
        'installation_down' => [
            'label' => 'Installation Down',
            'subject' => 'Installation unreachable: {{ installation.name }}',
            'body' => "The installation {{ installation.name }} ({{ installation.domain }}) has been unreachable since {{ datetime:since }}. Reason: {{ reason }}\n\nReview the installation status and the latest check results on the monitoring page.",
            'short' => 'Critical: {{ installation.name }} ({{ installation.domain }}) has been unreachable since {{ datetime:since }}: {{ reason }}',
        ],
        'installation_degraded' => [
            'label' => 'Installation Degraded',
            'subject' => 'Installation performance degraded: {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) is responding slowly: {{ reason }}',
        ],
        'installation_stale' => [
            'label' => 'Installation Stale',
            'subject' => 'No heartbeat from installation: {{ installation.name }}',
            'short' => 'No heartbeat has been received from {{ installation.name }} ({{ installation.domain }}) since {{ datetime:last_seen_at }}.',
        ],
        'installation_flapping' => [
            'label' => 'Installation Flapping',
            'subject' => 'Installation status is flapping: {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) changed state {{ transitions }} times in a short time.',
        ],
        'installation_recovered' => [
            'label' => 'Installation Recovered',
            'subject' => 'Installation is reachable again: {{ installation.name }}',
            'body' => 'The installation {{ installation.name }} ({{ installation.domain }}) is reachable again. Downtime: {{ duration }}.',
            'short' => '{{ installation.name }} is reachable again (downtime: {{ duration }}).',
        ],
        'incident_opened' => [
            'label' => 'Incident Opened',
            'subject' => 'Service incident: {{ incident.title }}',
            'body' => "A service incident has been opened: {{ incident.title }}\n\n{{ incident.summary }}\n\nYou can follow the progress on the status page and in the monitoring panel.",
            'short' => 'Incident opened: {{ incident.title }}',
        ],
        'incident_resolved' => [
            'label' => 'Incident Resolved',
            'subject' => 'Service incident resolved: {{ incident.title }}',
            'body' => "The following service incident has been resolved: {{ incident.title }}\n\n{{ incident.summary }}\n\nWe apologize for the inconvenience.",
            'short' => 'Incident resolved: {{ incident.title }}',
        ],
    ],

    'seo' => [
        'security_txt_expiring' => [
            'label' => 'security.txt Expiring',
            'subject' => 'The security.txt file is about to expire',
            'body' => 'The security.txt file expires on {{ date:expires_at }}, which is in {{ days:days_left }}. Renew the file so that security researchers can keep reaching current contact details.',
            'short' => 'The security.txt file expires in {{ days:days_left }} ({{ date:expires_at }}).',
        ],
        'audit_regression' => [
            'label' => 'SEO Audit Regression',
            'subject' => 'A regression was detected in the SEO audit',
            'short' => 'The latest SEO audit found {{ issue_count }} new issues.',
        ],
    ],

    'pwa' => [
        'health_degraded' => [
            'label' => 'PWA Health Degraded',
            'subject' => 'The app (PWA) health check reports problems',
            'short' => 'The PWA health report contains {{ issue_count }} issues.',
        ],
    ],

    'system' => [
        'digest_daily' => [
            'label' => 'Daily Digest',
            'subject' => 'Your daily notification digest: {{ digest.count }} notifications',
            'body' => "You received {{ digest.count }} low-priority notifications in the last 24 hours:\n\n{{ digest.items }}\n\nYou can turn this digest off on the My Notification Preferences page.",
        ],
        'queue_failures_high' => [
            'label' => 'Queue Failures High',
            'subject' => 'The number of failed queue jobs exceeded the threshold',
            'body' => 'The number of failed queue jobs has reached {{ failed_count }} (threshold: {{ threshold }}). Review the failed jobs; retry them or fix the cause if necessary.',
            'short' => 'Failed queue jobs: {{ failed_count }} (threshold: {{ threshold }}).',
        ],
        'mail_failover_activated' => [
            'label' => 'Mail Failover Activated',
            'subject' => 'Email sending switched to the backup driver',
            'body' => 'Because the primary email driver ({{ from_driver }}) did not respond, sending was moved to the backup driver ({{ to_driver }}). Check the primary driver’s settings and the provider status.',
            'short' => 'Email sending switched from {{ from_driver }} to {{ to_driver }}.',
        ],
        'mail_bounce_rate_high' => [
            'label' => 'Mail Bounce Rate High',
            'subject' => 'The email bounce rate exceeded the threshold',
            'body' => 'The rate of permanently bounced emails has reached {{ bounce_rate }}% (threshold: {{ threshold }}%). To protect the sender domain’s reputation, check the recipient list and the DNS records (SPF, DKIM, DMARC).',
            'short' => 'Email bounce rate: {{ bounce_rate }}% (threshold: {{ threshold }}%).',
        ],
        'sms_balance_low' => [
            'label' => 'SMS Balance Low',
            'subject' => 'The SMS provider balance fell below the threshold',
            'body' => 'The SMS provider balance has dropped to {{ balance }} (threshold: {{ threshold }}). SMS notifications cannot be sent once the balance runs out; top up the balance.',
            'short' => 'SMS balance is low: {{ balance }} (threshold: {{ threshold }}).',
        ],
        'sms_failure_spike' => [
            'label' => 'SMS Failure Spike',
            'subject' => 'Spike in SMS sending failures',
            'body' => 'The SMS failure rate in recent sends has risen to {{ failure_rate }}%. Check the provider credentials, the balance and the approval of the sender ID.',
            'short' => 'The SMS failure rate rose to {{ failure_rate }}%.',
        ],
        'scheduler_stalled' => [
            'label' => 'Scheduler Stalled',
            'subject' => 'Critical: scheduled tasks are not running',
            'body' => 'The last heartbeat from the scheduler was received on {{ datetime:last_seen_at }}. Scheduled tasks (rate updates, license scans, backups) may not be running; check the cron entry on the server.',
            'short' => 'Critical: the scheduler has stalled; last heartbeat {{ datetime:last_seen_at }}.',
        ],
        'backup_failed' => [
            'label' => 'Backup Failed',
            'subject' => 'Backup failed: {{ backup.name }}',
            'body' => "The backup “{{ backup.name }}” could not be completed. Reason: {{ reason }}\n\nWithout a healthy backup there is a risk of data loss; fix the problem and run the backup again manually.",
            'short' => 'Backup failed: {{ backup.name }} — {{ reason }}',
        ],
        'health_check_failed' => [
            'label' => 'Health Check Failed',
            'subject' => 'System health check failed: {{ check.name }}',
            'body' => "The health check “{{ check.name }}” failed: {{ reason }}\n\nReview the details on the system health page.",
            'short' => 'Health check failed: {{ check.name }} — {{ reason }}',
        ],
        'disk_space_low' => [
            'label' => 'Disk Space Low',
            'subject' => 'Server disk space is running low',
            'body' => 'Disk usage has reached {{ usage_percent }}% (threshold: {{ threshold }}%). If the disk fills up, backups, uploads and database writes may stop; clean up old backups and logs.',
            'short' => 'Disk usage: {{ usage_percent }}% (threshold: {{ threshold }}%).',
        ],
    ],

    'webhook' => [
        'endpoint_disabled' => [
            'label' => 'Webhook Endpoint Disabled',
            'subject' => 'Webhook endpoint disabled: {{ endpoint.name }}',
            'body' => "The webhook endpoint “{{ endpoint.name }}” has been disabled. Reason: {{ reason }}\n\nFix the endpoint and re-enable it on the webhooks page.",
            'short' => 'The webhook endpoint “{{ endpoint.name }}” was disabled: {{ reason }}',
        ],
    ],

    'api' => [
        'token_expiring' => [
            'label' => 'API Token Expiring',
            'subject' => 'Your API token is about to expire: {{ token.name }}',
            'body' => 'The API token “{{ token.name }}” expires on {{ date:token.expires_at }}, which is in {{ days:days_left }}. Create a new token so that integrations using this one are not interrupted.',
            'short' => 'The API token “{{ token.name }}” expires in {{ days:days_left }}.',
        ],
        'token_abuse_suspected' => [
            'label' => 'API Token Abuse',
            'subject' => 'Suspicious use of an API token: {{ token.name }}',
            'body' => '{{ attempts }} consecutive rejected or rate-limited requests were made with the token “{{ token.name }}” from {{ ip }}. The token may have been compromised; revoke it if necessary.',
            'short' => 'Suspicious use of the token “{{ token.name }}”: {{ attempts }} rejected requests from {{ ip }}.',
        ],
    ],

];

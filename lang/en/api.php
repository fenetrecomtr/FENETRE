<?php

/*
| Genel API, webhook ve geliştirici paneli metinleri (API hata gövdeleri dahil).
*/

return [
    'scopes' => [
        'api:access' => 'API access (required base scope)',
        'customers:read' => 'Read customers',
        'licenses:read' => 'Read licenses',
        'tickets:read' => 'Read support tickets',
        'tickets:reply' => 'Reply to support tickets',
        'payments:read' => 'Read payments',
    ],
    'actions' => [
        'copy' => 'Copy',
        'close' => 'Close',
    ],
    'tags' => [
        'meta' => 'Service status and token information',
        'customers' => 'Customer records',
        'licenses' => 'License records (license keys are never exposed)',
        'tickets' => 'Support tickets and replies',
        'payments' => 'Payment records',
    ],
    'openapi' => [
        'description' => 'Public REST API of the management panel. Authenticate with a personal access token sent as a Bearer token.',
        'security' => 'Personal access token created in the admin panel. The effective permission is the token scope intersected with the owner’s current role permissions.',
        'ok' => 'Successful response.',
        'unauthenticated' => 'Missing, invalid, expired or revoked token.',
        'forbidden' => 'The token lacks the required scope or the request is not allowed.',
        'validation_failed' => 'The request failed validation.',
        'rate_limited' => 'Too many requests. Retry after the time given in the Retry-After header.',
    ],
    'problems' => [
        'validation_failed' => [
            'title' => 'Validation failed',
            'detail' => 'The request contains invalid data.',
        ],
        'forbidden' => [
            'title' => 'Forbidden',
            'detail' => 'You are not allowed to perform this action.',
        ],
        'not_found' => [
            'title' => 'Not found',
            'detail' => 'The requested resource does not exist.',
        ],
        'rate_limited' => [
            'title' => 'Too many requests',
            'detail' => 'Request limit exceeded. Please retry later.',
        ],
        'unauthenticated' => [
            'title' => 'Unauthenticated',
            'detail' => 'A valid access token is required.',
        ],
        'method_not_allowed' => [
            'title' => 'Method not allowed',
            'detail' => 'This HTTP method is not supported on this endpoint.',
        ],
        'server_error' => [
            'title' => 'Server error',
            'detail' => 'The request could not be processed. Quote the request ID when contacting support.',
        ],
        'bad_request' => [
            'title' => 'Bad request',
            'detail' => 'The request could not be understood.',
        ],
        'api_disabled' => [
            'title' => 'API disabled',
            'detail' => 'The API is currently disabled.',
        ],
        'ip_not_allowed' => [
            'title' => 'IP address not allowed',
            'detail' => 'This token cannot be used from your IP address.',
        ],
        'insufficient_scope' => [
            'title' => 'Insufficient scope',
            'detail' => 'The token does not have the scope required for this endpoint.',
            'detail_with_scope' => 'The token does not have the required scope: :scope.',
        ],
        'idempotency_key_invalid' => [
            'title' => 'Invalid idempotency key',
            'detail' => 'The Idempotency-Key header must be 1 to 255 printable ASCII characters.',
        ],
        'idempotency_in_progress' => [
            'title' => 'Request in progress',
            'detail' => 'A request with this idempotency key is still being processed.',
        ],
        'idempotency_key_reused' => [
            'title' => 'Idempotency key reused',
            'detail' => 'This idempotency key was already used with a different request.',
        ],
        'ticket_not_writable' => [
            'title' => 'Ticket is not writable',
            'detail' => 'The ticket cannot receive this reply in its current state.',
        ],
    ],
    'tokens' => [
        'model' => 'API Token',
        'plural' => 'API Tokens',
        'never_used' => 'Never used',
        'fields' => [
            'name' => 'Name',
            'description' => 'Description',
            'owner' => 'Owner',
            'days' => 'Lifetime (Days)',
            'days_help' => 'Between 1 and :max days.',
            'scopes' => 'Scopes',
            'scopes_help' => 'Only scopes permitted by the owner’s role are listed.',
            'ip_allowlist' => 'Allowed IP Addresses',
            'ip_allowlist_help' => 'Optional. IP addresses or CIDR ranges; leave empty for no restriction.',
            'ip_allowlist_required' => 'Required. IP addresses or CIDR ranges.',
            'ip_invalid' => 'Enter a valid IP address or CIDR range.',
            'expires_at' => 'Expires',
            'last_used' => 'Last Used',
            'status' => 'Status',
        ],
        'status' => [
            'active' => 'Active',
            'revoked' => 'Revoked',
            'expired' => 'Expired',
        ],
        'actions' => [
            'create' => 'Create API Token',
            'usage' => 'Usage',
            'renew' => 'Renew',
            'revoke' => 'Revoke',
        ],
        'created' => [
            'title' => 'Token Created',
            'body' => 'Copy this token now. It is shown only once and cannot be retrieved later.',
        ],
        'renew' => [
            'heading' => 'Renew Token',
            'description' => 'A new token with the same settings is created. The old token stops working after :hours hours.',
        ],
        'revoke' => [
            'heading' => 'Revoke Token',
            'description' => 'The token stops working immediately. This cannot be undone.',
            'done' => 'Token revoked.',
        ],
        'usage' => [
            'heading' => 'Usage of “:name”',
            'summary' => 'Last 30 days: :requests requests, :errors errors, :limited rate-limited.',
        ],
        'errors' => [
            'lifetime' => 'The lifetime must be between 1 and :max days.',
            'allowlist_required' => 'An IP allowlist is required for new tokens.',
            'owner_missing' => 'The token owner no longer exists.',
            'not_renewable' => 'Only an active token can be renewed; create a new token for a revoked or expired one.',
            'unknown_scope' => 'Unknown scope: :scope.',
            'scope_not_granted' => 'The token owner is not permitted to use the scope: :scope.',
        ],
    ],
    'webhooks' => [
        'model' => 'Webhook Endpoint',
        'plural' => 'Webhook Endpoints',
        'test_queued' => 'Test event queued.',
        'fields' => [
            'name' => 'Name',
            'url' => 'URL',
            'url_help' => 'Must be a public HTTPS address. Private and internal addresses are blocked.',
            'description' => 'Description',
            'events' => 'Events',
            'events_count' => 'Events',
            'status' => 'Status',
            'last_success' => 'Last Success',
            'last_failure' => 'Last Failure',
            'consecutive_failures' => 'Consecutive Failures',
        ],
        'status' => [
            'active' => 'Active',
            'disabled' => 'Disabled',
            'auto_disabled' => 'Automatically Disabled',
        ],
        'actions' => [
            'create' => 'Create Webhook Endpoint',
            'test' => 'Send Test Event',
            'enable' => 'Enable',
            'disable' => 'Disable',
            'rotate' => 'Rotate Secret',
        ],
        'rotate' => [
            'heading' => 'Rotate Secret',
            'description' => 'A new secret is generated. The old secret stays valid for :hours more hours so receivers can switch without downtime.',
        ],
        'secret' => [
            'title' => 'Signing Secret',
            'body' => 'Copy this secret now. It is shown only once and cannot be retrieved later.',
        ],
        'errors' => [
            'limit' => 'The maximum of :max webhook endpoints has been reached.',
            'payload_expired' => 'The payload of this delivery has expired and can no longer be replayed.',
        ],
        'url_errors' => [
            'malformed' => 'The URL is malformed.',
            'userinfo' => 'The URL must not contain credentials.',
            'scheme' => 'The URL must use HTTPS.',
            'port' => 'This port is not allowed.',
            'unresolvable' => 'The host name could not be resolved.',
            'private_address' => 'The URL points to a private or internal address.',
        ],
        'events' => [
            'license' => [
                'issued' => 'License issued',
                'activated' => 'License activated',
                'expiring' => 'License expiring',
                'expired' => 'License expired',
                'suspended' => 'License suspended',
                'revoked' => 'License revoked',
                'module_granted' => 'License module granted',
            ],
            'release' => [
                'published' => 'Release published',
            ],
            'payment' => [
                'succeeded' => 'Payment succeeded',
                'failed' => 'Payment failed',
                'refunded' => 'Payment refunded',
            ],
            'subscription' => [
                'renewed' => 'Subscription renewed',
                'renewal_failed' => 'Subscription renewal failed',
                'cancelled' => 'Subscription cancelled',
            ],
            'billing' => [
                'invoice_issued' => 'Invoice issued',
                'invoice_overdue' => 'Invoice overdue',
            ],
            'support' => [
                'ticket_created' => 'Support ticket created',
                'ticket_replied_customer' => 'Customer replied to ticket',
            ],
            'webhook' => [
                'test' => 'Test event',
            ],
        ],
    ],
    'deliveries' => [
        'model' => 'Webhook Delivery',
        'plural' => 'Webhook Deliveries',
        'fields' => [
            'created_at' => 'Time',
            'endpoint' => 'Endpoint',
            'event' => 'Event',
            'attempt' => 'Attempt',
            'status' => 'Status',
            'response_status' => 'HTTP Status',
            'duration' => 'Duration',
        ],
        'status' => [
            'pending' => 'Pending',
            'retrying' => 'Retrying',
            'succeeded' => 'Succeeded',
            'failed' => 'Failed',
            'abandoned' => 'Abandoned',
        ],
        'actions' => [
            'response' => 'View Response',
            'replay' => 'Replay',
        ],
        'response' => [
            'heading' => 'Receiver Response',
            'empty' => 'No response was received.',
        ],
        'replay' => [
            'heading' => 'Replay Delivery',
            'description' => 'The delivery is sent again with the same event ID as a new delivery record.',
            'done' => 'Delivery queued for replay.',
        ],
    ],
    'overview' => [
        'navigation' => 'API Overview',
        'title' => 'API Overview',
        'download' => 'Download OpenAPI Document',
        'columns' => [
            'scope' => 'Scope',
            'description' => 'Description',
            'method' => 'Method',
            'path' => 'Path',
            'required_scope' => 'Required Scope',
            'summary' => 'Summary',
        ],
        'sections' => [
            'base' => 'Base Address',
            'scopes' => 'Scopes',
            'endpoints' => 'Endpoints',
        ],
    ],
    'console' => [
        'openapi_written' => 'OpenAPI document written to :path',
        'prune_done' => 'Pruned :logs API log records and cleared :payloads webhook payloads.',
        'recover_done' => ':count delivery was requeued.|:count deliveries were requeued.',
    ],

    'settings' => [
        'navigation' => 'API Settings',
        'title' => 'API Settings',
        'intro' => 'A blank field uses the environment (.env) value; a filled field overrides it. Security keys and SSRF rules cannot be changed from the panel.',
        'environment_default' => 'Environment Default',
        'on' => 'On',
        'off' => 'Off',
        'sections' => [
            'access' => 'Access and Limits',
            'webhooks' => 'Outgoing Webhooks',
        ],
        'fields' => [
            'enabled' => 'API Status',
            'require_ip_allowlist' => 'Require IP Allowlist',
            'token_default_days' => 'Default Token Lifetime (Days)',
            'token_max_days' => 'Maximum Token Lifetime (Days)',
            'rate_limit_per_minute' => 'Requests per Minute (Per Token)',
            'webhooks_enabled' => 'Webhook Status',
            'webhooks_max_endpoints' => 'Maximum Webhook Endpoints',
        ],
    ],
];

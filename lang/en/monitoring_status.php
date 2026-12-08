<?php

/*
| Live monitoring board and public status page: page, incident, subscription, email and admin copy.
*/

return [
    'status' => [
        'operational' => 'Operational',
        'degraded' => 'Degraded Performance',
        'partial_outage' => 'Partial Outage',
        'major_outage' => 'Major Outage',
        'maintenance' => 'Under Maintenance',
    ],
    'page' => [
        'title' => 'System Status',
        'description' => 'Current status of :site services, 90-day outage history, and maintenance announcements.',
    ],
    'maintenance' => [
        'generic' => 'Scheduled maintenance will be performed to improve our services.',
        'title' => 'Scheduled Maintenance',
    ],
    'incident' => [
        'titles' => [
            'down' => 'Service Outage',
            'degraded' => 'Degraded Performance',
            'stale' => 'Service Connectivity Issue',
            'flapping' => 'Unstable Service Behavior',
            'up' => 'Service Incident',
            'pending' => 'Service Incident',
            'paused' => 'Service Incident',
            'maintenance' => 'Maintenance Work',
        ],
        'stages' => [
            'investigating' => 'Investigating',
            'identified' => 'Identified',
            'monitoring' => 'Monitoring',
            'resolved' => 'Resolved',
        ],
        'kinds' => [
            'investigating' => 'Investigating',
            'identified' => 'Identified',
            'monitoring' => 'Monitoring',
            'resolved' => 'Resolved',
            'note' => 'Note',
        ],
    ],
    'mail' => [
        'subject' => [
            'confirm' => 'Confirm your :site status page subscription',
            'incident_published' => ':site: new incident reported',
            'incident_update' => ':site: incident update',
            'incident_resolved' => ':site: incident resolved',
            'maintenance' => ':site: scheduled maintenance announcement',
        ],
        'heading' => [
            'confirm' => ':site Status Notifications',
            'incident_published' => 'A new incident was reported',
            'incident_update' => 'An incident was updated',
            'incident_resolved' => 'An incident was resolved',
            'maintenance' => 'Scheduled maintenance announcement',
        ],
        'confirm_body' => 'We received a request to subscribe to :site status notifications. Click the button below to start your subscription.',
        'confirm_button' => 'Confirm Subscription',
        'confirm_ignore' => 'If you did not make this request, you can ignore this email; you will not receive notifications unless you confirm.',
        'view_incident' => 'View incident details',
        'view_status' => 'View the status page',
        'footer' => 'You are receiving this message because you subscribed to the :site status page.',
        'unsubscribe' => 'Unsubscribe',
    ],
    'components' => [
        'license_api' => [
            'name' => 'License API',
            'description' => 'License activation and verification service.',
        ],
        'update_delivery' => [
            'name' => 'Update Delivery',
            'description' => 'Downloads of new release packages.',
        ],
        'website' => [
            'name' => 'Website',
            'description' => 'The public website and customer area.',
        ],
        'support' => [
            'name' => 'Support',
            'description' => 'Support tickets and email communication.',
        ],
    ],
    'groups' => [
        'platform' => 'Platform Services',
    ],
    'checks' => [
        'LicenseApiCheck' => 'License API check',
        'UpdateDeliveryCheck' => 'Update delivery check',
        'WebsiteCheck' => 'Website check',
        'SupportCheck' => 'Support check',
    ],
    'console' => [
        'refreshed' => 'Status page components evaluated; changed: :changed.',
    ],
    'panel' => [
        'live' => [
            'navigation' => 'Live Status Board',
            'title' => 'Live Status Board',
            'description' => 'Updates the moment an installation changes state; if the connection drops, the board falls back to polling on its own.',
            'connected' => 'Live',
            'polling' => 'Refreshing (:seconds s)',
            'strip_label' => 'Status summary',
            'attention' => 'Needs Attention',
            'open_incidents' => 'Open incidents: :count',
            'all_clear' => 'No installations need attention.',
            'feed' => 'Latest State Changes',
            'feed_empty' => 'No state changes have been recorded yet.',
        ],
        'components' => [
            'model' => 'Status Component',
            'plural' => 'Status Components',
            'none' => 'None',
            'sections' => [
                'content' => 'Content',
                'behavior' => 'Behavior',
            ],
            'fields' => [
                'name' => 'Name',
                'description' => 'Description',
                'key' => 'Key',
                'group_key' => 'Group',
                'sort' => 'Order',
                'check_class' => 'Internal Check',
                'status_override' => 'Manual Status',
                'is_public' => 'Show on Status Page',
                'state' => 'Check Result',
            ],
            'help' => [
                'key' => 'Lowercase letters, digits, and underscores; this is a permanent identifier.',
                'group_key' => 'Components in the same group appear under one heading on the page.',
                'check_class' => 'When selected, the status is determined automatically every minute; when empty, only the manual status applies.',
                'status_override' => 'While set, this status is shown instead of the check result (for maintenance or a known incident).',
                'is_public' => 'When off, the component is visible only in the admin panel.',
            ],
        ],
    ],
    'tracker_issues' => '{1} Issues were recorded on 1 of the last :days days.|[2,*] Issues were recorded on :count of the last :days days.',
];

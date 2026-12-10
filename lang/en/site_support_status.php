<?php

/*
| Public support portal (/support) and public status page (/status) interface texts.
| Form field names and validation attributes live in `support_portal`; the status, incident and mail vocabulary in `monitoring_status`.
*/

return [
    'support' => [
        'script_wait' => 'The form is getting ready. If the button stays disabled, check your connection and reload the page; your text stays on this page.',
        'request_error' => [
            'network' => 'The request could not be sent. Check your connection and try again; your text is still here.',
            'offline' => 'You are offline. Try again when the connection is back; your text is still here.',
            'expired' => 'This page has expired. Reload it to continue.',
            'throttled' => 'Too many attempts in a short time. Wait a moment and try again.',
            'server' => 'The action could not be completed. Try again shortly; your text is still here.',
            'retry' => 'Try Again',
            'reload' => 'Reload Page',
        ],
        'home' => [
            'title' => 'Support Center',
            'description' => 'Send us your question or request here. While you type the subject, suggested help articles often give an answer right away.',
            'form' => [
                'title' => 'Open a Support Request',
                'description' => 'The more detail you give, the faster we can reply.',
                'optional' => 'Optional Details',
                'help' => [
                    'subject' => 'Summarize your issue in a few words.',
                    'body' => 'Describe what you were trying to do, what happened and any error message.',
                    'domain' => 'The domain where the problem occurs, for example example.com.',
                    'license_key' => 'If it is verified, your request is linked to your license; otherwise it is ignored.',
                    'attachments' => 'Up to :count files. Files that fail the security check are not accepted.',
                ],
                'consent' => 'I agree that my personal data is processed to answer my request.',
                'submit' => 'Send Request',
                'noscript' => 'Bot verification requires JavaScript. Enable JavaScript to send the form, or send your request by email.',
            ],
            'suggestions' => [
                'title' => 'Check These First',
                'description' => 'These articles about your topic may solve the problem.',
                'dismiss' => 'Not Helpful',
            ],
            'aside_label' => 'Help and Contact',
            'lookup' => [
                'title' => 'Find My Requests',
                'description' => 'Enter your email address and we will send a link to your recent requests.',
                'submit' => 'Send Link',
                'sent' => 'If a request exists for this address, we sent a link that is valid for :hours hours. Check your inbox and spam folder.',
                'noscript' => 'Bot verification requires JavaScript. Enable JavaScript to request a link.',
            ],
            'status' => [
                'title' => 'System Status',
                'description' => 'See the current state of our services and maintenance announcements.',
                'open' => 'Open Status Page',
            ],
            'contact' => [
                'title' => 'Other Ways',
                'description' => 'You can also reach us directly.',
            ],
        ],
        'received' => [
            'title' => 'Request Received',
            'description' => 'Your request has reached the support team. An email with your request number and tracking link follows shortly.',
            'reference' => 'Your Request Number',
            'next' => [
                'title' => 'What Happens Next',
                'steps' => [
                    'confirm' => [
                        'title' => 'Confirmation Email',
                        'description' => 'You receive an email with your request number and tracking link.',
                    ],
                    'review' => [
                        'title' => 'Team Review',
                        'description' => 'Our support team reviews your request and asks for more details if needed.',
                    ],
                    'reply' => [
                        'title' => 'Reply',
                        'description' => 'Replies arrive by email; you can continue the conversation from the same link.',
                    ],
                ],
            ],
            'rejected' => [
                'title' => 'Some Attachments Were Not Added',
                'description' => 'These files were not attached to your request because they failed the security check.',
            ],
            'back' => 'Back to Support Center',
        ],
        'tickets' => [
            'title' => 'My Requests',
            'description' => 'Requests you opened in the last :days days. Select one to see details and the conversation.',
            'columns' => [
                'number' => 'Number',
                'subject' => 'Subject',
                'status' => 'Status',
                'updated' => 'Last Update',
            ],
            'new' => 'Open a New Request',
            'empty' => [
                'title' => 'No Requests Found',
                'description' => 'There are no recent requests for this address.',
            ],
        ],
        'ticket' => [
            'page_title' => 'Request :number',
            'details' => 'Request Details',
            'fields' => [
                'number' => 'Request Number',
                'status' => 'Status',
                'type' => 'Type',
                'opened' => 'Opened',
                'updated' => 'Last Activity',
            ],
            'conversation' => [
                'title' => 'Conversation',
                'you' => 'You',
                'redacted' => 'This message was removed for privacy reasons.',
                'empty' => 'There are no messages to show in this request yet.',
            ],
            'reply' => [
                'title' => 'Write a Reply',
                'help' => 'Your reply is sent to the support team by email.',
                'submit' => 'Send Reply',
                'sent' => 'Your reply was sent. We will get back to you as soon as possible.',
                'resolve' => 'My Issue Is Resolved',
                'resolve_help' => 'If your issue is fixed, you can mark the request as resolved.',
            ],
            'status' => [
                'new' => 'Received',
                'open' => 'In Progress',
                'pending' => 'Awaiting Your Reply',
                'on_hold' => 'On Hold',
                'resolved' => 'Resolved',
                'closed' => 'Closed',
                'merged' => 'Closed',
            ],
        ],
        'csat' => [
            'title' => 'Satisfaction Survey',
            'description' => 'Sharing your experience helps us improve our service.',
            'ticket' => 'Request :number',
            'question' => 'How satisfied are you with the resolution of your request?',
            'scale' => [
                'low' => 'Not satisfied at all',
                'high' => 'Very satisfied',
            ],
            'comment' => 'Your Comment',
            'comment_help' => 'Up to :max characters.',
            'choose_rating' => 'Please choose a rating.',
            'submit' => 'Submit Rating',
            'thanks' => [
                'title' => 'Thank You',
                'description' => 'Your feedback was saved.',
                'badge' => 'Thank You',
            ],
            'invalid' => [
                'title' => 'Link Not Valid',
                'description' => 'This survey link is invalid or has expired.',
                'badge' => 'Invalid Link',
            ],
        ],
        'denied' => [
            'title' => 'This Link Cannot Be Opened',
            'description' => 'The link may be invalid, expired or revoked. You can request a new link with your email address below.',
        ],
    ],

    'status' => [
        'overall' => [
            'operational' => 'All systems are operational.',
            'degraded' => 'Some services are experiencing degraded performance.',
            'partial_outage' => 'Some services are experiencing an outage.',
            'major_outage' => 'Services are experiencing a major outage.',
            'maintenance' => 'Scheduled maintenance is in progress.',
        ],
        'updated' => 'Last updated: :time',
        'strip' => [
            'label' => 'Component Status Summary',
        ],
        'components' => [
            'title' => 'Services',
            'uptime' => ':percent uptime',
            'no_data' => 'No measurements yet',
        ],
        'bars' => [
            'summary' => 'Daily status for the last :days days',
            'older' => ':days days ago',
            'today' => 'Today',
            'no_data' => 'No data',
            'details' => 'Daily Details',
            'columns' => [
                'day' => 'Day',
                'status' => 'Status',
                'downtime' => 'Downtime',
            ],
            'minutes' => ':count min',
            'clear' => 'No downtime was recorded in the last :days days.',
        ],
        'incidents' => [
            'active' => [
                'title' => 'Ongoing Incidents',
                'none' => 'There are no ongoing incidents right now.',
            ],
            'recent' => [
                'title' => 'Past Incidents',
                'none' => 'No incident was resolved in the last :days days.',
            ],
            'started' => 'Started',
            'resolved' => 'Resolved',
            'impact' => 'Impact',
            'updates' => 'Updates',
            'no_updates' => 'No update has been published for this incident yet.',
            'back' => 'Back to Status Page',
        ],
        'maintenance' => [
            'title' => 'Maintenance Announcements',
            'active' => 'Maintenance in Progress',
            'upcoming' => 'Upcoming Maintenance',
        ],
        'subscribe' => [
            'title' => 'Subscribe to Updates',
            'description' => 'Receive incident and maintenance announcements by email. A subscription starts with the confirmation link in the email.',
            'email' => 'Email Address',
            'submit' => 'Subscribe',
            'trap' => 'Leave this field empty',
            'feeds' => 'Feeds',
        ],
        'subscription' => [
            'received' => [
                'title' => 'Check Your Email',
                'description' => 'If the address is valid, we sent a confirmation link. The subscription starts when you open the link.',
            ],
            'confirm' => [
                'title' => 'Confirm Your Subscription',
                'description' => 'Use the button below to start receiving status notifications.',
            ],
            'confirmed' => [
                'title' => 'Subscription Confirmed',
                'description' => 'We will send incident and maintenance announcements to this address.',
            ],
            'unavailable' => [
                'title' => 'Confirmation Not Completed',
                'description' => 'This subscription cannot be confirmed; it may already have been canceled. You can subscribe again on the status page.',
            ],
            'unsubscribe' => [
                'title' => 'Unsubscribe',
                'description' => 'Use the button below to stop status notifications to this address.',
            ],
            'unsubscribed' => [
                'title' => 'You Have Unsubscribed',
                'description' => 'We will no longer send status notifications to this address. If you change your mind, you can subscribe again on the status page.',
            ],
            'error' => [
                'title' => 'Subscription Not Saved',
                'description' => 'Enter a valid email address and try again.',
            ],
            'back' => 'Back to Status Page',
        ],
    ],
];

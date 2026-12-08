<?php

/*
| Error page copy (403, 404, 410, 419, 429, 500, 503 and the generic 4xx/5xx fallbacks). Titles use title case; messages use
| sentence case. No text contains a brand, a domain name or technical detail.
*/

return [
    'reference' => 'Reference',
    '403' => ['title' => 'Access Denied', 'message' => 'You do not have permission to view this page.'],
    '404' => ['title' => 'Page Not Found', 'message' => 'The page you are looking for could not be found or may have been removed.'],
    '410' => ['title' => 'Content Removed', 'message' => 'The content you are looking for was permanently removed and is no longer available.'],
    '419' => ['title' => 'Session Expired', 'message' => 'Your session timed out because the page stayed open for too long. Refresh the page and try again.'],
    '429' => ['title' => 'Too Many Requests', 'message' => 'You sent too many requests in a short time. Wait a moment and try again.'],
    '500' => ['title' => 'Something Went Wrong', 'message' => 'An unexpected error occurred while processing your request. If the problem persists, give the reference below to support.'],
    '503' => ['title' => 'Temporary Maintenance', 'message' => 'The service is unavailable right now. Please try again shortly.'],
    '4xx' => ['title' => 'Request Not Completed', 'message' => 'Your request could not be processed. Check the details and try again.'],
    '5xx' => ['title' => 'Server Error', 'message' => 'The server cannot handle your request right now. Please try again in a moment.'],
];

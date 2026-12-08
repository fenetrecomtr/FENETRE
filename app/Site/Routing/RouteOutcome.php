<?php

namespace App\Site\Routing;

/** Bir yolun çözümleme sonucu. */
enum RouteOutcome: string
{
    case Found = 'found';
    case Redirect = 'redirect';
    case Gone = 'gone';
    case NotFound = 'not_found';
}

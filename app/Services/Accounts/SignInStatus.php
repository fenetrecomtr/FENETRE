<?php

namespace App\Services\Accounts;

/** Giriş denemesinin sonucu. */
enum SignInStatus
{
    case Administrator;
    case TwoFactor;
    case Customer;
    case Unverified;
    case Failed;
}

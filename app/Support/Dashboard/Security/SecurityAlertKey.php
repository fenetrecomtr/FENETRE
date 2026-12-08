<?php

namespace App\Support\Dashboard\Security;

/** Güvenlik denetimlerinin sabit anahtarları (erteleme kaydı ve dil anahtarı bunlarla anılır). */
enum SecurityAlertKey: string
{
    case SecurityTxt = 'security_txt';
    case SigningKey = 'signing_key';
    case AdminMfa = 'admin_mfa';
    case FailedLogins = 'failed_logins';
    case LockedAccounts = 'locked_accounts';
    case UnsignedRelease = 'unsigned_release';
    case FailedJobs = 'failed_jobs';
    case Realtime = 'realtime';
    case Search = 'search';
    case DebugMode = 'debug_mode';
}

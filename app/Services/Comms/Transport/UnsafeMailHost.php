<?php

namespace App\Services\Comms\Transport;

use RuntimeException;

/** SMTP/IMAP sunucu adı iç ağ ya da genel olmayan bir adrese çözüldüğü için bağlantı kurulmadı. */
final class UnsafeMailHost extends RuntimeException {}

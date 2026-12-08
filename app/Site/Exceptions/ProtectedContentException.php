<?php

namespace App\Site\Exceptions;

use LogicException;

/** Korunan içerik (sistem sayfası) silinmeye ya da kimliği değiştirilmeye çalışıldı. */
final class ProtectedContentException extends LogicException {}

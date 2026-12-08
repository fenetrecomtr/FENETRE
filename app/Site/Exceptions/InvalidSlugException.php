<?php

namespace App\Site\Exceptions;

use RuntimeException;

/** Slug biçimi geçersiz ya da ayrılmış bir yol parçası. */
final class InvalidSlugException extends RuntimeException {}

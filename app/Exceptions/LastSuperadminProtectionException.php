<?php

namespace App\Exceptions;

use RuntimeException;

final class LastSuperadminProtectionException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Superadmin terakhir tidak dapat diturunkan perannya.');
    }
}

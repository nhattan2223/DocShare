<?php

namespace App\Exceptions;

class InsufficientCreditException extends \RuntimeException
{
    protected $message = 'Bạn không đủ điểm.';
}

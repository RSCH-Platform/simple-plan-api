<?php

namespace App\Enums;

enum RestoreRollbackStatus: string
{
    case Processing = 'processing';
    case Success = 'success';
    case Failed = 'failed';
}

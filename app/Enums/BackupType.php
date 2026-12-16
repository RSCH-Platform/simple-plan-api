<?php

namespace App\Enums;

enum BackupType: string
{
    case Manual = 'manual';
    case Automatic = 'automatic';
    case Safety = 'safety';
}

<?php

namespace App\Enums;

enum RestoreStep: string
{
    case ValidatingArchive = 'validating_archive';
    case PreparingRestore = 'preparing_restore';
    case CreatingSafetyBackup = 'creating_safety_backup';
    case RestoringDatabase = 'restoring_database';
    case RestoringMinio = 'restoring_minio';
    case RestoringLocalStorage = 'restoring_local_storage';
    case VerifyingRestore = 'verifying_restore';
    case RollingBack = 'rolling_back';
    case Finalizing = 'finalizing';
}

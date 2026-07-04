<?php

namespace App\Enums;

enum ImportStagingStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Imported = 'imported';
    case Duplicate = 'duplicate';
}

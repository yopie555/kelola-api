<?php

namespace App\Enums;

enum FcmStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Partial = 'partial';
    case Failed = 'failed';
    case Skipped = 'skipped';
}

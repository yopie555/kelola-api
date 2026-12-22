<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Active = 'active';
    case Draft = 'draft';
    case Archived = 'archived';
}

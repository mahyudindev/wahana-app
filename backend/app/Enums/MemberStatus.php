<?php

namespace App\Enums;

enum MemberStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Blocked = 'blocked';
    case Archived = 'archived';
}

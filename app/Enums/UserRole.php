<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'SUPER_ADMIN';
    case ADMIN       = 'ADMIN';
    case MANAGER     = 'MANAGER';
    case OPERATOR    = 'OPERATOR';
    case USER        = 'USER';
}
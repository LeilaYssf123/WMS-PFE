<?php

namespace App\Enums;

enum ReceptionStatus: string
{
    case PLANNED = 'PLANNED';
    case AT_QUAY = 'AT_QUAY';
    case IN_PROGRESS = 'IN_PROGRESS';
    case COMPLETED = 'COMPLETED';
    case PARTIAL = 'PARTIAL';
    case CANCELLED = 'CANCELLED';
}
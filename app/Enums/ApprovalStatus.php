<?php

namespace App\Enums;

enum ApprovalStatus: string
{
    case PENDING_L1 = 'PENDING_L1';
    case PENDING_L2 = 'PENDING_L2';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case SENT_BACK = 'SENT_BACK';
}

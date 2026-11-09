<?php

namespace WiserWebSolutions\Lobbyist\Enums;

enum MeasureType: string
{
    case Bill = 'bill';
    case SimpleResolution = 'simple_resolution';
    case ConcurrentResolution = 'concurrent_resolution';
    case JointResolution = 'joint_resolution';
    case ConstitutionalAmendment = 'constitutional_amendment';

    public function requiresExecutiveApproval(): bool
    {
        return in_array($this, [self::Bill, self::JointResolution], true);
    }
}

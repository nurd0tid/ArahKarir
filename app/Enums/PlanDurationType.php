<?php

namespace App\Enums;

enum PlanDurationType: string
{
    case Days = 'days';
    case Months = 'months';
    case FixedEnd = 'fixed_end';
}

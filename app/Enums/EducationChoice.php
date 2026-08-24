<?php

namespace App\Enums;

enum EducationChoice: string
{
    case Catalog = 'catalog';
    case Other = 'other';
    case NotApplicable = 'not_applicable';
}

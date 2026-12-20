<?php

namespace App\Enums;

enum FeeStructureType: string
{
    case Fixed = 'fixed';
    case ClassWise = 'class_wise';

    // [SK-FIX-001 | 2026-12-20] compare.blade.php `->label()` bulata tha par method nahi thi (500 error); SchoolOwnershipType jaisa label
    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Fixed',
            self::ClassWise => 'Class-wise',
        };
    }
}

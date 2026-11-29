<?php

declare(strict_types=1);

namespace App\Enums;

enum EducationType: string
{
    case Degree = 'degree';
    case Certification = 'certification';

    public function label(): string
    {
        return match ($this) {
            self::Degree => 'Degree',
            self::Certification => 'Certification',
        };
    }
}

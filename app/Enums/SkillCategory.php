<?php

declare(strict_types=1);

namespace App\Enums;

enum SkillCategory: string
{
    case TallAndBackend = 'TALL Stack & Backend';
    case DatabasesAndDevops = 'Databases & DevOps';
    case AiAssistedWorkflows = 'AI-Assisted Workflows';

    public function label(): string
    {
        return $this->value;
    }
}

<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Lead = 'lead';
    case Engineer = 'engineer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Lead => 'Lead Tim',
            self::Engineer => 'Engineer',
        };
    }
}

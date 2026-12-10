<?php

namespace App\Enums;

enum OrganizationLevel: string
{
    case Provincial = 'provincial';
    case Regional = 'regional';
    case Local = 'local';
    case Sublocal = 'sous-local';

    public function label(): string
    {
        return match ($this) {
            self::Provincial => 'Provincial',
            self::Regional => 'Régional',
            self::Local => 'Local',
            self::Sublocal => 'Sous-local',
        };
    }

    public function pluralLabel(): string
    {
        return match ($this) {
            self::Provincial => 'Provinciales',
            self::Regional => 'Régionales',
            self::Local => 'Locales',
            self::Sublocal => 'Sous-locales',
        };
    }

    /**
     * The level created by a responsable at this level, or null if this level cannot have children.
     */
    public function childLevel(): ?self
    {
        return match ($this) {
            self::Provincial => self::Regional,
            self::Regional => self::Local,
            self::Local => self::Sublocal,
            self::Sublocal => null,
        };
    }

    /**
     * This level and every level below it, from most to least senior.
     *
     * @return array<int, self>
     */
    public function andBelow(): array
    {
        return match ($this) {
            self::Provincial => [self::Provincial, self::Regional, self::Local, self::Sublocal],
            self::Regional => [self::Regional, self::Local, self::Sublocal],
            self::Local => [self::Local, self::Sublocal],
            self::Sublocal => [self::Sublocal],
        };
    }

    /**
     * Seniority rank: lower is more senior. Provincial is the most senior level.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Provincial => 0,
            self::Regional => 1,
            self::Local => 2,
            self::Sublocal => 3,
        };
    }
}

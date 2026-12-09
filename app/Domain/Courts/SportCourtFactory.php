<?php

declare(strict_types=1);

namespace App\Domain\Courts;

use InvalidArgumentException;

/**
 * Creates a concrete court instance from its supported business type.
 */
final class SportCourtFactory
{
    public static function create(
        string $type,
        string $courtCode,
        string $name,
        float $baseDayRate,
        float $baseNightRate,
    ): SportCourt {
        return match (strtolower(trim($type))) {
            'futsal' => new FutsalCourt($courtCode, $name, $baseDayRate, $baseNightRate),
            'badminton' => new BadmintonCourt($courtCode, $name, $baseDayRate, $baseNightRate),
            'padel' => new PadelCourt($courtCode, $name, $baseDayRate, $baseNightRate),
            default => throw new InvalidArgumentException('Tipe lapangan harus futsal, badminton, atau padel.'),
        };
    }
}

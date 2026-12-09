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
        array $specification = [],
        bool $isActive = true,
    ): SportCourt {
        $type = strtolower(trim($type));
        $sharedOptions = ['night_start_hour', 'facilities'];
        $specificOptions = match ($type) {
            'futsal' => ['floor_type', 'lamp_surcharge_per_night_hour'],
            'badminton' => ['carpet_grade', 'includes_shuttlecock_fee', 'night_rate_discount_rate'],
            'padel' => [
                'is_indoor',
                'racket_rental_included',
                'prime_time_night_multiplier',
                'indoor_ac_surcharge_per_hour',
            ],
            default => throw new InvalidArgumentException('Tipe lapangan harus futsal, badminton, atau padel.'),
        };

        self::assertAllowedOptions($specification, [...$sharedOptions, ...$specificOptions]);

        $nightStartHour = self::intOption($specification, 'night_start_hour', 17);
        $facilities = self::stringListOption($specification, 'facilities');

        return match ($type) {
            'futsal' => new FutsalCourt(
                $courtCode,
                $name,
                $baseDayRate,
                $baseNightRate,
                floorType: self::stringOption($specification, 'floor_type', 'interlock'),
                nightStartHour: $nightStartHour,
                isActive: $isActive,
                facilities: $facilities,
                lampSurchargePerNightHour: self::floatOption(
                    $specification,
                    'lamp_surcharge_per_night_hour',
                    25000.0,
                ),
            ),
            'badminton' => new BadmintonCourt(
                $courtCode,
                $name,
                $baseDayRate,
                $baseNightRate,
                carpetGrade: self::stringOption($specification, 'carpet_grade', 'standard'),
                includesShuttlecockFee: self::boolOption($specification, 'includes_shuttlecock_fee', true),
                nightStartHour: $nightStartHour,
                isActive: $isActive,
                facilities: $facilities,
                nightRateDiscountRate: self::floatOption(
                    $specification,
                    'night_rate_discount_rate',
                    0.10,
                ),
            ),
            'padel' => new PadelCourt(
                $courtCode,
                $name,
                $baseDayRate,
                $baseNightRate,
                isIndoor: self::boolOption($specification, 'is_indoor', false),
                racketRentalIncluded: self::boolOption($specification, 'racket_rental_included', false),
                nightStartHour: $nightStartHour,
                isActive: $isActive,
                facilities: $facilities,
                primeTimeNightMultiplier: self::floatOption(
                    $specification,
                    'prime_time_night_multiplier',
                    1.25,
                ),
                indoorAcSurchargePerHour: self::floatOption(
                    $specification,
                    'indoor_ac_surcharge_per_hour',
                    30000.0,
                ),
            ),
        };
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  list<string>  $allowedKeys
     */
    private static function assertAllowedOptions(array $options, array $allowedKeys): void
    {
        $unknownKeys = array_diff(array_keys($options), $allowedKeys);

        if ($unknownKeys !== []) {
            throw new InvalidArgumentException(
                'Atribut spesifikasi tidak dikenal: '.implode(', ', $unknownKeys),
            );
        }
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private static function stringOption(array $options, string $key, string $default): string
    {
        $value = array_key_exists($key, $options) ? $options[$key] : $default;

        if (! is_string($value)) {
            throw new InvalidArgumentException(sprintf('Atribut %s harus berupa teks.', $key));
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private static function boolOption(array $options, string $key, bool $default): bool
    {
        $value = array_key_exists($key, $options) ? $options[$key] : $default;

        if (! is_bool($value)) {
            throw new InvalidArgumentException(sprintf('Atribut %s harus berupa boolean.', $key));
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private static function intOption(array $options, string $key, int $default): int
    {
        $value = array_key_exists($key, $options) ? $options[$key] : $default;

        if (! is_int($value)) {
            throw new InvalidArgumentException(sprintf('Atribut %s harus berupa integer.', $key));
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private static function floatOption(array $options, string $key, float $default): float
    {
        $value = array_key_exists($key, $options) ? $options[$key] : $default;

        if (! is_int($value) && ! is_float($value)) {
            throw new InvalidArgumentException(sprintf('Atribut %s harus berupa angka.', $key));
        }

        return (float) $value;
    }

    /**
     * @param  array<string, mixed>  $options
     * @return list<string>
     */
    private static function stringListOption(array $options, string $key): array
    {
        $value = array_key_exists($key, $options) ? $options[$key] : [];

        if (! is_array($value) || ! array_is_list($value)) {
            throw new InvalidArgumentException(sprintf('Atribut %s harus berupa daftar.', $key));
        }

        foreach ($value as $item) {
            if (! is_string($item)) {
                throw new InvalidArgumentException(sprintf('Setiap item %s harus berupa teks.', $key));
            }
        }

        return array_values($value);
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Courts;

use App\Domain\Support\VenuePricingRules;
use App\Exceptions\Domain\CourtUnavailableException;
use App\Exceptions\Domain\InvalidOperatingHourException;
use App\Exceptions\Domain\SportVenueException;
use App\Interfaces\DynamicPricingInterface;

/**
 * Base domain model for an active or inactive sports venue court.
 */
abstract class SportCourt implements DynamicPricingInterface
{
    /**
     * @var list<array{courtCode: string, type: string, durationSeconds: float}>
     */
    private static array $lifecycleLog = [];

    private string $courtCode;

    private string $name;

    private float $baseDayRate;

    private float $baseNightRate;

    private int $nightStartHour;

    private bool $isActive;

    /**
     * @var list<string>
     */
    private array $facilities;

    private bool $debugLifecycle = false;

    private float $createdAt = 0.0;

    /**
     * @param  list<string>  $facilities
     */
    public function __construct(
        string $courtCode,
        string $name,
        float $baseDayRate,
        float $baseNightRate,
        int $nightStartHour = VenuePricingRules::NIGHT_START_HOUR,
        bool $isActive = true,
        array $facilities = [],
        bool $debugLifecycle = false,
    ) {
        $this->createdAt = microtime(true);
        $this->setCourtCode($courtCode);
        $this->setName($name);
        $this->setBaseDayRate($baseDayRate);
        $this->setBaseNightRate($baseNightRate);
        $this->setNightStartHour($nightStartHour);
        $this->setIsActive($isActive);
        $this->setFacilities($facilities);

        $this->debugLifecycle = $debugLifecycle;
    }

    public function __destruct()
    {
        if (! $this->debugLifecycle) {
            return;
        }

        self::$lifecycleLog[] = [
            'courtCode' => $this->courtCode,
            'type' => $this->getCourtType(),
            'durationSeconds' => max(0.0, microtime(true) - $this->createdAt),
        ];
    }

    abstract public function getCourtType(): string;

    abstract public function calculateSessionPrice(
        int $startHour,
        int $durationHours,
        bool $isWeekend = false,
    ): float;

    abstract public function getMinimumDownPaymentRate(): float;

    abstract public function getRecommendedCapacity(): int;

    final public function getCourtIdentifier(): string
    {
        return strtoupper($this->courtCode);
    }

    public function getCourtCode(): string
    {
        return $this->courtCode;
    }

    public function setCourtCode(string $courtCode): void
    {
        $courtCode = trim($courtCode);

        if ($courtCode === '') {
            throw new SportVenueException(
                'Kode lapangan tidak boleh kosong.',
                'INVALID_COURT_CODE',
                ['courtCode' => $courtCode],
            );
        }

        $this->courtCode = $courtCode;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new SportVenueException(
                'Nama lapangan tidak boleh kosong.',
                'INVALID_COURT_NAME',
                ['name' => $name],
            );
        }

        $this->name = $name;
    }

    public function getBaseDayRate(): float
    {
        return $this->baseDayRate;
    }

    public function setBaseDayRate(float $baseDayRate): void
    {
        $this->baseDayRate = $this->validateNonNegativeRate($baseDayRate, 'Tarif siang');
    }

    public function getBaseNightRate(): float
    {
        return $this->baseNightRate;
    }

    public function setBaseNightRate(float $baseNightRate): void
    {
        $this->baseNightRate = $this->validateNonNegativeRate($baseNightRate, 'Tarif malam');
    }

    public function getNightStartHour(): int
    {
        return $this->nightStartHour;
    }

    public function setNightStartHour(int $nightStartHour): void
    {
        if ($nightStartHour < 0 || $nightStartHour > 23) {
            throw new InvalidOperatingHourException(
                'Jam mulai malam harus berada di antara 0 dan 23.',
                ['nightStartHour' => $nightStartHour],
            );
        }

        $this->nightStartHour = $nightStartHour;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }

    /**
     * @return list<string>
     */
    public function getFacilities(): array
    {
        return $this->facilities;
    }

    /**
     * @param  list<string>  $facilities
     */
    public function setFacilities(array $facilities): void
    {
        if (! array_is_list($facilities)) {
            throw new SportVenueException(
                'Fasilitas harus berupa daftar teks.',
                'INVALID_COURT_FACILITIES',
            );
        }

        $normalizedFacilities = [];

        foreach ($facilities as $facility) {
            if (! is_string($facility) || trim($facility) === '') {
                throw new SportVenueException(
                    'Setiap fasilitas harus berupa teks yang tidak kosong.',
                    'INVALID_COURT_FACILITIES',
                    ['facility' => $facility],
                );
            }

            $normalizedFacilities[] = trim($facility);
        }

        $this->facilities = array_values(array_unique($normalizedFacilities));
    }

    /**
     * Splits a session into day and night hours using the court's night start.
     *
     * @return array{day: int, night: int}
     */
    public function getSessionHourBreakdown(int $startHour, int $durationHours): array
    {
        $this->validateSession($startHour, $durationHours);

        $dayHours = 0;
        $nightHours = 0;

        for ($offset = 0; $offset < $durationHours; $offset++) {
            $hour = $startHour + $offset;

            if ($hour >= $this->nightStartHour) {
                $nightHours++;

                continue;
            }

            $dayHours++;
        }

        return ['day' => $dayHours, 'night' => $nightHours];
    }

    /**
     * @return array{dayHours: int, nightHours: int, dayCost: float, nightCost: float}
     */
    public function getDayNightBreakdown(int $startHour, int $durationHours): array
    {
        $this->assertAvailable();
        $hours = $this->getSessionHourBreakdown($startHour, $durationHours);

        return [
            'dayHours' => $hours['day'],
            'nightHours' => $hours['night'],
            'dayCost' => round($hours['day'] * $this->baseDayRate, 2),
            'nightCost' => round($hours['night'] * $this->baseNightRate, 2),
        ];
    }

    public function isPeakHour(int $hour): bool
    {
        return VenuePricingRules::isPeakHour($hour);
    }

    public function assertAvailable(): void
    {
        if (! $this->isActive) {
            throw new CourtUnavailableException($this->getCourtIdentifier(), $this->name);
        }
    }

    /**
     * @return list<array{courtCode: string, type: string, durationSeconds: float}>
     */
    public static function getLifecycleLog(): array
    {
        return self::$lifecycleLog;
    }

    public static function clearLifecycleLog(): void
    {
        self::$lifecycleLog = [];
    }

    protected function validateSession(int $startHour, int $durationHours): void
    {
        if (
            $durationHours < 1
            || $startHour < VenuePricingRules::OPENING_HOUR
            || $startHour >= VenuePricingRules::CLOSING_HOUR
            || $durationHours > VenuePricingRules::CLOSING_HOUR - $startHour
        ) {
            throw new InvalidOperatingHourException(
                'Sesi harus berdurasi positif dan berada pada jam operasional 06:00–23:00.',
                [
                    'startHour' => $startHour,
                    'durationHours' => $durationHours,
                    'closingHour' => VenuePricingRules::CLOSING_HOUR,
                ],
            );
        }
    }

    private function validateNonNegativeRate(float $rate, string $label): float
    {
        if (! is_finite($rate) || $rate < 0) {
            throw new SportVenueException(
                $label.' tidak boleh negatif atau tidak terhingga.',
                'INVALID_COURT_RATE',
                ['rate' => $rate, 'label' => $label],
            );
        }

        return $rate;
    }
}

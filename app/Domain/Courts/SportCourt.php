<?php

declare(strict_types=1);

namespace App\Domain\Courts;

use InvalidArgumentException;

/**
 * Base domain model for an active or inactive sports venue court.
 */
abstract class SportCourt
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
        int $nightStartHour = 17,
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

    public function getCourtCode(): string
    {
        return $this->courtCode;
    }

    public function setCourtCode(string $courtCode): void
    {
        $courtCode = trim($courtCode);

        if ($courtCode === '') {
            throw new InvalidArgumentException('Kode lapangan tidak boleh kosong.');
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
            throw new InvalidArgumentException('Nama lapangan tidak boleh kosong.');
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
            throw new InvalidArgumentException('Jam mulai malam harus berada di antara 0 dan 23.');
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
            throw new InvalidArgumentException('Fasilitas harus berupa daftar teks.');
        }

        $normalizedFacilities = [];

        foreach ($facilities as $facility) {
            if (! is_string($facility) || trim($facility) === '') {
                throw new InvalidArgumentException('Setiap fasilitas harus berupa teks yang tidak kosong.');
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

    protected function calculateBasePrice(int $startHour, int $durationHours): float
    {
        $hours = $this->getSessionHourBreakdown($startHour, $durationHours);

        return round(
            ($hours['day'] * $this->baseDayRate) + ($hours['night'] * $this->baseNightRate),
            2,
        );
    }

    protected function validateSession(int $startHour, int $durationHours): void
    {
        if ($startHour < 0 || $startHour > 23) {
            throw new InvalidArgumentException('Jam mulai sesi harus berada di antara 0 dan 23.');
        }

        if ($durationHours < 1 || $startHour + $durationHours > 24) {
            throw new InvalidArgumentException('Durasi sesi harus positif dan tidak boleh melewati tengah malam.');
        }
    }

    private function validateNonNegativeRate(float $rate, string $label): float
    {
        if (! is_finite($rate) || $rate < 0) {
            throw new InvalidArgumentException($label.' tidak boleh negatif atau tidak terhingga.');
        }

        return $rate;
    }
}

<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Data;

use DateTimeImmutable;
use DateTimeInterface;

class PumpData extends ApiData
{
    public function __construct(
        public ?DateTimeInterface $clock = null,
        public ?float $reservoir = null,
        public ?float $batteryVoltage = null,
        public ?string $batteryStatus = null,
        public ?string $status = null,
        public ?bool $bolusing = null,
        public ?bool $suspended = null,
        public ?float $iob = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return array_filter([
            'clock' => $this->clock?->format('Y-m-d\TH:i:s.000\Z'),
            'reservoir' => $this->reservoir,
            'battery' => array_filter([
                'status' => $this->batteryStatus,
                'voltage' => $this->batteryVoltage,
            ], fn (mixed $value): bool => $value !== null),
            'status' => array_filter([
                'status' => $this->status,
                'bolusing' => $this->bolusing,
                'suspended' => $this->suspended,
            ], fn (mixed $value): bool => $value !== null),
            'iob' => array_filter([
                'bolusiob' => $this->iob,
            ], fn (mixed $value): bool => $value !== null),
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    public static function fromApiArray(array $api_array): self
    {
        $clock = self::getNullableString($api_array, 'clock');
        $battery = isset($api_array['battery']) ? self::getArray($api_array, 'battery') : [];
        $status = isset($api_array['status']) ? self::getArray($api_array, 'status') : [];
        $iob = isset($api_array['iob']) ? self::getArray($api_array, 'iob') : [];

        return new self(
            clock: $clock !== null ? new DateTimeImmutable($clock) : null,
            reservoir: self::getNullableFloat($api_array, 'reservoir'),
            batteryVoltage: self::getNullableFloat($battery, 'voltage'),
            batteryStatus: self::getNullableString($battery, 'status'),
            status: self::getNullableString($status, 'status'),
            bolusing: self::getNullableBool($status, 'bolusing'),
            suspended: self::getNullableBool($status, 'suspended'),
            iob: self::getNullableFloat($iob, 'bolusiob') ?? self::getNullableFloat($iob, 'iob'),
        );
    }
}

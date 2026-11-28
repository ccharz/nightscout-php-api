<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Data;

use DateTimeImmutable;
use DateTimeInterface;

class EntryData extends ApiData
{
    public function __construct(
        public DateTimeInterface $date,
        public DateTimeInterface $sysTime,
        public string $type,
        public float $sgv,
        public ?float $delta,
        public string $direction,
        public ?float $noise,
        public ?float $rssi,
        public ?float $filtered,
        public ?float $unfiltered,
        public string $device,
        public ?string $id = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'dateString' => $this->date->format('Y-m-d\TH:i:s.000\Z'),
            ...($this->id !== null ? ['_id' => $this->id] : []),
        ];
    }

    public static function fromApiArray(array $api_array): self
    {
        return new self(
            new DateTimeImmutable(self::getString($api_array, 'dateString')),
            new DateTimeImmutable(self::getString($api_array, 'sysTime')),
            self::getString($api_array, 'type'),
            self::getFloat($api_array, 'sgv'),
            self::getNullableFloat($api_array, 'delta'),
            self::getString($api_array, 'direction'),
            self::getNullableFloat($api_array, 'noise'),
            self::getNullableFloat($api_array, 'rssi'),
            self::getNullableFloat($api_array, 'filtered'),
            self::getNullableFloat($api_array, 'unfiltered'),
            self::getString($api_array, 'device'),
            self::getNullableString($api_array, '_id'),
        );
    }
}

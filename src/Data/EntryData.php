<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Data;

use DateTimeImmutable;
use DateTimeInterface;
use UnexpectedValueException;

class EntryData extends ApiData
{
    public function __construct(
        public DateTimeInterface $date,
        public ?DateTimeInterface $sysTime,
        public string $type,
        public float $sgv,
        public ?float $delta,
        public ?string $direction,
        public ?float $noise,
        public ?float $rssi,
        public ?float $filtered,
        public ?float $unfiltered,
        public ?string $device,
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
        $sys_time = self::getNullableString($api_array, 'sysTime');

        return new self(
            self::parseDate($api_array),
            $sys_time !== null ? new DateTimeImmutable($sys_time) : null,
            self::getString($api_array, 'type'),
            self::getFloat($api_array, 'sgv'),
            self::getNullableFloat($api_array, 'delta'),
            self::getNullableString($api_array, 'direction'),
            self::getNullableFloat($api_array, 'noise'),
            self::getNullableFloat($api_array, 'rssi'),
            self::getNullableFloat($api_array, 'filtered'),
            self::getNullableFloat($api_array, 'unfiltered'),
            self::getNullableString($api_array, 'device'),
            self::getNullableString($api_array, '_id'),
        );
    }

    /**
     * Uses dateString when present, otherwise falls back to date (epoch milliseconds).
     *
     * @param  array<mixed>  $api_array
     */
    private static function parseDate(array $api_array): DateTimeImmutable
    {
        $date_string = self::getNullableString($api_array, 'dateString');

        if ($date_string !== null) {
            return new DateTimeImmutable($date_string);
        }

        if (! isset($api_array['date'])) {
            throw new UnexpectedValueException('Expected "dateString" or "date" to be set');
        }

        return new DateTimeImmutable('@'.intdiv((int) self::getFloat($api_array, 'date'), 1000));
    }
}

<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Data;

use DateTimeImmutable;
use DateTimeInterface;

class DeviceStatusData extends ApiData
{
    public function __construct(
        public DateTimeInterface $created_at,
        public string $device,
        public ?float $uploaderBattery = null,
        public ?PumpData $pump = null,
        public ?string $id = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'created_at' => $this->created_at->format('Y-m-d\TH:i:s.000\Z'),
            'device' => $this->device,
            ...($this->uploaderBattery !== null ? ['uploader' => ['battery' => $this->uploaderBattery]] : []),
            ...($this->pump instanceof PumpData ? ['pump' => $this->pump->toApiArray()] : []),
            ...($this->id !== null ? ['_id' => $this->id] : []),
        ];
    }

    public static function fromApiArray(array $api_array): self
    {
        $uploader = isset($api_array['uploader']) ? self::getArray($api_array, 'uploader') : [];

        return new self(
            created_at: new DateTimeImmutable(self::getString($api_array, 'created_at')),
            device: self::getString($api_array, 'device'),
            uploaderBattery: self::getNullableFloat($uploader, 'battery'),
            pump: isset($api_array['pump']) ? PumpData::fromApiArray(self::getArray($api_array, 'pump')) : null,
            id: self::getNullableString($api_array, '_id'),
        );
    }
}

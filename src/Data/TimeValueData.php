<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Data;

use DateInterval;

class TimeValueData extends ApiData
{
    public function __construct(
        public readonly DateInterval $time,
        public readonly float $value
    ) {}

    /**
     * @return array{time: string, value: float, timeAsSeconds: int}
     */
    public function toApiArray(): array
    {
        return [
            'time' => $this->time->format('%H:%I'),
            'value' => $this->value,
            'timeAsSeconds' => 0,
        ];
    }

    public static function fromApiArray(array $api_array): self
    {
        return new TimeValueData(
            new DateInterval('P0000-00-00T'.self::getString($api_array, 'time').':00'),
            self::getFloat($api_array, 'value')
        );
    }
}

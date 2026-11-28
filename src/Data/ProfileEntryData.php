<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Data;

class ProfileEntryData extends ApiData
{
    /**
     * @param  TimeValueData[]  $basalRate
     * @param  TimeValueData[]  $carbRatio
     * @param  TimeValueData[]  $insulinSensibilityFactor
     * @param  TimeValueData[]  $targetBloodSugarHigh
     * @param  TimeValueData[]  $targetBloodSugarLow
     */
    public function __construct(
        public string $name,
        public float $carb_absorption_per_hour,
        public float $hours_of_insulin_action,
        public float $delay = 20,
        public string $timezone = 'UTC',
        public array $basalRate = [],
        public array $carbRatio = [],
        public array $insulinSensibilityFactor = [],
        public array $targetBloodSugarHigh = [],
        public array $targetBloodSugarLow = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'name' => $this->name,
            'carbs_hr' => $this->carb_absorption_per_hour,
            'dia' => $this->hours_of_insulin_action,
            'delay' => $this->delay,
            'timezone' => $this->timezone,
            'basal' => array_map(
                fn (TimeValueData $timeValueData): array => $timeValueData->toApiArray(),
                $this->basalRate,
            ),
            'carbratio' => array_map(
                fn (TimeValueData $timeValueData): array => $timeValueData->toApiArray(),
                $this->carbRatio,
            ),
            'sens' => array_map(
                fn (TimeValueData $timeValueData): array => $timeValueData->toApiArray(),
                $this->insulinSensibilityFactor,
            ),
            'target_high' => array_map(
                fn (TimeValueData $timeValueData): array => $timeValueData->toApiArray(),
                $this->targetBloodSugarHigh,
            ),
            'target_low' => array_map(
                fn (TimeValueData $timeValueData): array => $timeValueData->toApiArray(),
                $this->targetBloodSugarLow,
            ),
        ];
    }

    public static function fromApiArray(array $api_array): self
    {
        return new self(
            name: self::getString($api_array, 'name'),
            carb_absorption_per_hour: self::getFloat($api_array, 'carbs_hr'),
            hours_of_insulin_action: self::getFloat($api_array, 'dia'),
            delay: self::getFloat($api_array, 'delay'),
            timezone: self::getString($api_array, 'timezone'),
            basalRate: self::getTimeValues($api_array, 'basal'),
            carbRatio: self::getTimeValues($api_array, 'carbratio'),
            insulinSensibilityFactor: self::getTimeValues($api_array, 'sens'),
            targetBloodSugarHigh: self::getTimeValues($api_array, 'target_high'),
            targetBloodSugarLow: self::getTimeValues($api_array, 'target_low'),
        );
    }

    /**
     * @param  array<mixed>  $api_array
     * @return TimeValueData[]
     */
    private static function getTimeValues(array $api_array, string $key): array
    {
        return array_values(array_map(
            fn (mixed $timeValue): TimeValueData => TimeValueData::fromApiArray(self::ensureArray($timeValue, $key)),
            self::getArray($api_array, $key),
        ));
    }
}

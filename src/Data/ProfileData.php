<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Data;

use Ccharz\NightscoutPhpApi\Enum\Unit;
use DateTimeImmutable;
use DateTimeInterface;
use Exception;

class ProfileData extends ApiData
{
    /**
     * @param  ProfileEntryData[]  $profiles
     */
    public function __construct(
        public DateTimeInterface $starts_at,
        public DateTimeInterface $created_at,
        public string $default_profile,
        public Unit $units,
        public array $profiles = [],
        public ?string $id = null,
        public ?DateTimeInterface $updated_at = null,
    ) {}

    public function defaultProfile(): ProfileEntryData
    {
        if (! $defaultProfile = current(
            array_filter(
                $this->profiles,
                fn (ProfileEntryData $profile): bool => $profile->name === $this->default_profile)
        )) {
            throw new Exception('Default profile not found');
        }

        return $defaultProfile;
    }

    /**
     * @return array{
     *      created_at: string,
     *      defaultProfile: string,
     *      mills: int,
     *      srvModified: float,
     *      startDate: string,
     *      units: string,
     *      store: array<string,array<string,mixed>>,
     *      _id?: string,
     * }
     *
     * @throws Exception
     */
    public function toApiArray(): array
    {
        $profiles = [];

        $starts_at = $this->starts_at->format('Y-m-d\TH:i:s.000\Z');

        foreach ($this->profiles as $profile) {
            if (isset($profiles[$profile->name])) {
                throw new Exception('Multiple profiles with the same name "'.$profile->name.'"');
            }

            $profiles[$profile->name] = [
                ...$profile->toApiArray(),
                'startDate' => $starts_at,
            ];
        }

        return [
            'created_at' => $this->created_at->format('Y-m-d\TH:i:s.000\Z'),
            'defaultProfile' => $this->default_profile,
            'mills' => 0,
            'srvModified' => $this->updated_at instanceof DateTimeInterface
                ? floatval($this->updated_at->format('Uv'))
                : floor(microtime(true) * 1000),
            'startDate' => $starts_at,
            'units' => $this->units->value,
            'store' => $profiles,
            ...($this->id !== null ? ['_id' => $this->id] : []),
        ];
    }

    public static function fromApiArray(array $api_array): self
    {
        $profiles = [];

        foreach (self::getArray($api_array, 'store') as $name => $profile) {
            $profiles[] = ProfileEntryData::fromApiArray([
                ...self::ensureArray($profile, 'store.'.$name),
                'name' => (string) $name,
            ]);
        }

        return new self(
            new DateTimeImmutable(self::getString($api_array, 'startDate')),
            new DateTimeImmutable(self::getString($api_array, 'created_at')),
            self::getString($api_array, 'defaultProfile'),
            Unit::from(self::getString($api_array, 'units')),
            $profiles,
            self::getNullableString($api_array, '_id'),
            new DateTimeImmutable('@'.(self::getFloat($api_array, 'srvModified') / 1000))
        );
    }
}

<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Tests\Data;

use Ccharz\NightscoutPhpApi\Data\ProfileData;
use Ccharz\NightscoutPhpApi\Data\ProfileEntryData;
use Ccharz\NightscoutPhpApi\Enum\Unit;
use DateTimeImmutable;
use Exception;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class ProfileDataTest extends TestCase
{
    /**
     * @param  ProfileEntryData[]  $profiles
     */
    private function profile(array $profiles, string $default_profile = 'Default'): ProfileData
    {
        return new ProfileData(
            new DateTimeImmutable('1970-01-01T00:00:00Z'),
            new DateTimeImmutable('2025-02-21T13:17:46Z'),
            $default_profile,
            Unit::MgPerDl,
            $profiles,
        );
    }

    public function test_default_profile(): void
    {
        $default = new ProfileEntryData('Default', 20, 3);

        $profile = $this->profile([new ProfileEntryData('Other', 20, 3), $default]);

        $this->assertSame($default, $profile->defaultProfile());
    }

    public function test_default_profile_not_found_throws(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Default profile not found');

        $this->profile([new ProfileEntryData('Other', 20, 3)])->defaultProfile();
    }

    public function test_to_api_array_without_id_and_updated_at(): void
    {
        $api_array = $this->profile([new ProfileEntryData('Default', 20, 3)])->toApiArray();

        $this->assertArrayNotHasKey('_id', $api_array);
        $this->assertGreaterThan(0, $api_array['srvModified']);
        $this->assertSame('1970-01-01T00:00:00.000Z', $api_array['store']['Default']['startDate']);
    }

    public function test_duplicate_profile_names_throw(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Multiple profiles with the same name "Default"');

        $this->profile([
            new ProfileEntryData('Default', 20, 3),
            new ProfileEntryData('Default', 30, 4),
        ])->toApiArray();
    }

    public function test_invalid_store_entry_throws(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected "store.Default" to be an array');

        ProfileData::fromApiArray([
            'startDate' => '1970-01-01T00:00:00.000Z',
            'created_at' => '2025-02-21T13:17:46.000Z',
            'defaultProfile' => 'Default',
            'units' => 'mg/dl',
            'srvModified' => 1740143866614,
            'store' => ['Default' => 'invalid'],
        ]);
    }
}

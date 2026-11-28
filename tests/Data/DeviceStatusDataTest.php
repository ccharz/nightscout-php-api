<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Tests\Data;

use Ccharz\NightscoutPhpApi\Data\DeviceStatusData;
use Ccharz\NightscoutPhpApi\Data\PumpData;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class DeviceStatusDataTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function withPump(): array
    {
        return [
            '_id' => '000000000000000000000011',
            'device' => 'openaps://test',
            'created_at' => '2025-11-28T12:57:38.693Z',
            'uploader' => ['battery' => 79, 'type' => 'PHONE'],
            'pump' => [
                'clock' => '2025-11-28T12:57:00.000Z',
                'reservoir' => 112.5,
                'battery' => ['status' => 'normal', 'voltage' => 1.39],
                'status' => ['status' => 'normal', 'bolusing' => false, 'suspended' => false],
            ],
        ];
    }

    public function test_from_api_array_with_pump(): void
    {
        $device_status = DeviceStatusData::fromApiArray($this->withPump());

        $this->assertInstanceOf(PumpData::class, $device_status->pump);
        $this->assertSame(112.5, $device_status->pump->reservoir);
        $this->assertSame(1.39, $device_status->pump->batteryVoltage);
        $this->assertSame('normal', $device_status->pump->batteryStatus);
        $this->assertSame('normal', $device_status->pump->status);
        $this->assertFalse($device_status->pump->bolusing);
        $this->assertFalse($device_status->pump->suspended);
        $this->assertSame('2025-11-28 12:57', $device_status->pump->clock?->format('Y-m-d H:i'));
    }

    public function test_to_api_array_with_pump(): void
    {
        $this->assertSame([
            'created_at' => '2025-11-28T12:57:38.000Z',
            'device' => 'openaps://test',
            'uploader' => ['battery' => 79.0],
            'pump' => [
                'clock' => '2025-11-28T12:57:00.000Z',
                'reservoir' => 112.5,
                'battery' => ['status' => 'normal', 'voltage' => 1.39],
                'status' => ['status' => 'normal', 'bolusing' => false, 'suspended' => false],
            ],
            '_id' => '000000000000000000000011',
        ], DeviceStatusData::fromApiArray($this->withPump())->toApiArray());
    }

    public function test_minimal_device_status(): void
    {
        $device_status = DeviceStatusData::fromApiArray([
            'device' => 'test-phone',
            'created_at' => '2025-11-28T12:57:38.693Z',
            'pump' => [],
        ]);

        $this->assertNull($device_status->uploaderBattery);
        $this->assertNull($device_status->id);
        $this->assertNotNull($device_status->pump);
        $this->assertNull($device_status->pump->clock);
        $this->assertSame([
            'created_at' => '2025-11-28T12:57:38.000Z',
            'device' => 'test-phone',
            'pump' => [],
        ], $device_status->toApiArray());
    }

    public function test_invalid_boolean_throws(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected "bolusing" to be a boolean');

        PumpData::fromApiArray(['status' => ['bolusing' => 'yes']]);
    }

    public function test_pump_iob_uses_bolusiob(): void
    {
        $pump = PumpData::fromApiArray(['iob' => ['bolusiob' => 1.25, 'iob' => 2.5]]);

        $this->assertSame(1.25, $pump->iob);
        $this->assertSame(['iob' => ['bolusiob' => 1.25]], $pump->toApiArray());
    }

    public function test_pump_iob_falls_back_to_iob(): void
    {
        $this->assertSame(2.5, PumpData::fromApiArray(['iob' => ['iob' => 2.5]])->iob);
    }

    public function test_pump_iob_defaults_to_null(): void
    {
        $this->assertNull(PumpData::fromApiArray([])->iob);
    }
}

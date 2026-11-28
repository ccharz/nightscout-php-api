<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Tests\Data;

use Ccharz\NightscoutPhpApi\Data\EntryData;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class EntryDataTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function minimalEntry(): array
    {
        return [
            'dateString' => '2025-02-21T18:01:00.000Z',
            'sysTime' => '2025-02-21T18:01:00.000Z',
            'type' => 'sgv',
            'sgv' => 179,
            'direction' => 'Flat',
            'device' => 'test-device',
        ];
    }

    public function test_optional_fields_default_to_null(): void
    {
        $entry = EntryData::fromApiArray($this->minimalEntry());

        $this->assertSame(179.0, $entry->sgv);
        $this->assertNull($entry->delta);
        $this->assertNull($entry->noise);
        $this->assertNull($entry->rssi);
        $this->assertNull($entry->filtered);
        $this->assertNull($entry->unfiltered);
        $this->assertNull($entry->id);
    }

    public function test_numeric_strings_are_accepted(): void
    {
        $entry = EntryData::fromApiArray([...$this->minimalEntry(), 'sgv' => '180', 'delta' => '-2.5']);

        $this->assertSame(180.0, $entry->sgv);
        $this->assertSame(-2.5, $entry->delta);
    }

    public function test_to_api_array(): void
    {
        $entry = EntryData::fromApiArray($this->minimalEntry());

        $this->assertSame(['dateString' => '2025-02-21T18:01:00.000Z'], $entry->toApiArray());

        $entry->id = 'abc';

        $this->assertSame(['dateString' => '2025-02-21T18:01:00.000Z', '_id' => 'abc'], $entry->toApiArray());
    }

    public function test_to_array(): void
    {
        $array = EntryData::fromApiArray($this->minimalEntry())->toArray();

        $this->assertSame('sgv', $array['type']);
        $this->assertArrayHasKey('delta', $array);
    }

    public function test_missing_string_throws(): void
    {
        $api_array = $this->minimalEntry();
        unset($api_array['type']);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected "type" to be a string');

        EntryData::fromApiArray($api_array);
    }

    public function test_non_numeric_float_throws(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected "sgv" to be numeric');

        EntryData::fromApiArray([...$this->minimalEntry(), 'sgv' => 'high']);
    }

    public function test_sys_time_direction_and_device_are_optional(): void
    {
        $api_array = $this->minimalEntry();
        unset($api_array['sysTime'], $api_array['direction'], $api_array['device']);

        $entry = EntryData::fromApiArray($api_array);

        $this->assertNull($entry->sysTime);
        $this->assertNull($entry->direction);
        $this->assertNull($entry->device);
    }

    public function test_date_falls_back_to_epoch_milliseconds(): void
    {
        $api_array = $this->minimalEntry();
        unset($api_array['dateString']);

        $entry = EntryData::fromApiArray([...$api_array, 'date' => 1740160860000]);

        $this->assertSame('2025-02-21T18:01:00.000Z', $entry->toApiArray()['dateString']);
    }

    public function test_missing_date_throws(): void
    {
        $api_array = $this->minimalEntry();
        unset($api_array['dateString']);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected "dateString" or "date" to be set');

        EntryData::fromApiArray($api_array);
    }
}

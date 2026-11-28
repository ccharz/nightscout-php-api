<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Tests\Data;

use Ccharz\NightscoutPhpApi\Data\TreatmentData;
use PHPUnit\Framework\TestCase;

final class TreatmentDataTest extends TestCase
{
    public function test_carelink_bolus(): void
    {
        $treatment = TreatmentData::fromApiArray([
            '_id' => '000000000000000000000001',
            'eventType' => '<none>',
            'enteredBy' => 'CareLink Follow',
            'insulin' => 0.5,
            'carbs' => null,
            'insulinInjections' => '[]',
            'created_at' => '2025-11-28T12:00:00.000Z',
        ]);

        $this->assertSame(0.5, $treatment->insulin);
        $this->assertNull($treatment->carbs);
        $this->assertSame([
            'created_at' => '2025-11-28T12:00:00.000Z',
            'eventType' => '<none>',
            'insulin' => 0.5,
            'enteredBy' => 'CareLink Follow',
            '_id' => '000000000000000000000001',
        ], $treatment->toApiArray());
    }

    public function test_temporary_target(): void
    {
        $treatment = TreatmentData::fromApiArray([
            'eventType' => 'Temporary Target',
            'created_at' => '2026-11-28T12:00:00.000Z',
            'duration' => 60,
            'targetTop' => '150',
            'targetBottom' => 140,
            'notes' => 'Sport',
        ]);

        $this->assertSame(60.0, $treatment->duration);
        $this->assertSame(150.0, $treatment->targetTop);
        $this->assertSame(140.0, $treatment->targetBottom);
        $this->assertSame('Sport', $treatment->notes);
        $this->assertNull($treatment->id);
    }
}

<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Data;

use DateTimeImmutable;
use DateTimeInterface;

class TreatmentData extends ApiData
{
    public function __construct(
        public DateTimeInterface $created_at,
        public ?string $eventType = null,
        public ?float $insulin = null,
        public ?float $carbs = null,
        public ?float $duration = null,
        public ?float $targetTop = null,
        public ?float $targetBottom = null,
        public ?string $enteredBy = null,
        public ?string $notes = null,
        public ?string $id = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return array_filter([
            'created_at' => $this->created_at->format('Y-m-d\TH:i:s.000\Z'),
            'eventType' => $this->eventType,
            'insulin' => $this->insulin,
            'carbs' => $this->carbs,
            'duration' => $this->duration,
            'targetTop' => $this->targetTop,
            'targetBottom' => $this->targetBottom,
            'enteredBy' => $this->enteredBy,
            'notes' => $this->notes,
            '_id' => $this->id,
        ], fn (mixed $value): bool => $value !== null);
    }

    public static function fromApiArray(array $api_array): self
    {
        return new self(
            created_at: new DateTimeImmutable(self::getString($api_array, 'created_at')),
            eventType: self::getNullableString($api_array, 'eventType'),
            insulin: self::getNullableFloat($api_array, 'insulin'),
            carbs: self::getNullableFloat($api_array, 'carbs'),
            duration: self::getNullableFloat($api_array, 'duration'),
            targetTop: self::getNullableFloat($api_array, 'targetTop'),
            targetBottom: self::getNullableFloat($api_array, 'targetBottom'),
            enteredBy: self::getNullableString($api_array, 'enteredBy'),
            notes: self::getNullableString($api_array, 'notes'),
            id: self::getNullableString($api_array, '_id'),
        );
    }
}

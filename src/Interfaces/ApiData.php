<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Interfaces;

interface ApiData
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(): array;

    /**
     * @param  array<mixed>  $api_array
     */
    public static function fromApiArray(array $api_array): self;
}

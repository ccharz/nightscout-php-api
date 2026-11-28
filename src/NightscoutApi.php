<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi;

use Ccharz\NightscoutPhpApi\Data\DeviceStatusData;
use Ccharz\NightscoutPhpApi\Data\EntryData;
use Ccharz\NightscoutPhpApi\Data\ProfileData;
use Ccharz\NightscoutPhpApi\Data\TreatmentData;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use UnexpectedValueException;

class NightscoutApi
{
    private string $bearerToken;

    public function __construct(protected readonly HttpClientInterface $client, protected readonly string $url, protected readonly string $token, private readonly ?string $store_response_at = null) {}

    protected function getBearerToken(): string
    {
        if (! isset($this->bearerToken)) {
            $response = $this->client->request(
                'GET',
                $this->url.'/api/v2/authorization/request/'.$this->token
            );

            $this->bearerToken = $response->toArray()['token'];
        }

        return $this->bearerToken;
    }

    /**
     * @param  array<string,mixed>  $options
     * @return array<mixed>
     */
    protected function request(string $endpoint, string $method = 'GET', array $options = []): array
    {
        $response = $this->client->request(
            $method,
            $this->url.'/api'.$endpoint,
            [
                'auth_bearer' => $this->getBearerToken(),
                ...$options,
            ]
        );

        if ($this->store_response_at !== null) {
            file_put_contents($this->store_response_at, $response->getContent());
        }

        return $response->toArray();
    }

    /**
     * @return array<mixed>
     */
    public function test(): array
    {
        return $this->request(
            '/v1/experiments/test'
        );
    }

    /**
     * @param  array<string,mixed>  $query
     * @return ProfileData[]
     */
    public function getProfiles(array $query = []): array
    {
        $result = $this->request(
            '/v1/profile',
            'GET',
            [
                'query' => $query,
            ],
        );

        return array_values(array_map(
            fn (mixed $api_data): ProfileData => ProfileData::fromApiArray(
                is_array($api_data) ? $api_data : throw new UnexpectedValueException('Expected profile to be an array')
            ),
            $result
        ));
    }

    public function storeProfile(ProfileData $data): void
    {
        $this->request(
            '/v1/profile',
            'PUT',
            [
                'json' => $data->toApiArray(),
            ]
        );
    }

    public function deleteProfile(string $id): void
    {
        $this->request(
            '/v1/profile/'.$id,
            'DELETE'
        );
    }

    /**
     * @param  array<string,mixed>  $query
     * @return EntryData[]
     */
    public function getEntries(?string $spec = null, array $query = []): array
    {
        $result = $this->request(
            '/v1/entries'.($spec !== null ? '/'.$spec : '').'.json',
            'GET',
            [
                'query' => $query,
            ],
        );

        return array_values(array_map(
            fn (mixed $api_data): EntryData => EntryData::fromApiArray(
                is_array($api_data) ? $api_data : throw new UnexpectedValueException('Expected entry to be an array')
            ),
            $result
        ));
    }

    /**
     * @param  array<string,mixed>  $query
     * @return TreatmentData[]
     */
    public function getTreatments(array $query = []): array
    {
        $result = $this->request(
            '/v1/treatments',
            'GET',
            [
                'query' => $query,
            ],
        );

        return array_values(array_map(
            fn (mixed $api_data): TreatmentData => TreatmentData::fromApiArray(
                is_array($api_data) ? $api_data : throw new UnexpectedValueException('Expected treatment to be an array')
            ),
            $result
        ));
    }

    /**
     * @param  array<string,mixed>  $query
     * @return DeviceStatusData[]
     */
    public function getDeviceStatus(array $query = []): array
    {
        $result = $this->request(
            '/v1/devicestatus',
            'GET',
            [
                'query' => $query,
            ],
        );

        return array_values(array_map(
            fn (mixed $api_data): DeviceStatusData => DeviceStatusData::fromApiArray(
                is_array($api_data) ? $api_data : throw new UnexpectedValueException('Expected device status to be an array')
            ),
            $result
        ));
    }
}

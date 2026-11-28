<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi;

use Ccharz\NightscoutPhpApi\Data\DeviceStatusData;
use Ccharz\NightscoutPhpApi\Data\EntryData;
use Ccharz\NightscoutPhpApi\Data\ProfileData;
use Ccharz\NightscoutPhpApi\Data\TreatmentData;
use DateMalformedStringException;
use SensitiveParameter;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;
use UnexpectedValueException;

class NightscoutApi
{
    public function __construct(protected readonly HttpClientInterface $client, protected readonly string $url, #[SensitiveParameter] protected readonly string $token, private readonly ?string $store_response_at = null) {}

    /**
     * @return array<string,mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'url' => $this->url,
            'token' => '***',
            'store_response_at' => $this->store_response_at,
        ];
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
                ...$options,
                'headers' => [
                    ...(is_array($options['headers'] ?? null) ? $options['headers'] : []),
                    'api-secret' => $this->token,
                ],
            ]
        );

        if ($this->store_response_at !== null) {
            file_put_contents($this->store_response_at, $response->getContent());
        }

        return $response->toArray();
    }

    /**
     * @template T of object
     *
     * @param  array<mixed>  $result
     * @param  callable(array<mixed>): T  $factory
     * @param  (callable(mixed, Throwable): void)|null  $on_invalid
     * @return list<T>
     */
    protected function mapRows(array $result, callable $factory, string $label, ?callable $on_invalid): array
    {
        $rows = [];

        foreach ($result as $api_data) {
            try {
                $rows[] = $factory(
                    is_array($api_data) ? $api_data : throw new UnexpectedValueException('Expected '.$label.' to be an array')
                );
            } catch (UnexpectedValueException|DateMalformedStringException $e) {
                if ($on_invalid === null) {
                    throw $e;
                }

                $on_invalid($api_data, $e);
            }
        }

        return $rows;
    }

    /**
     * Verifies that the token is accepted by the server. Nightscout always
     * answers /verifyauth with HTTP 200, so the result has to be checked.
     *
     * @return array<mixed>
     */
    public function test(): array
    {
        $result = $this->request(
            '/v1/verifyauth'
        );

        $auth = $result['message'] ?? null;

        if (! is_array($auth) || ($auth['message'] ?? null) !== 'OK') {
            throw new UnexpectedValueException('Nightscout did not authorize the token');
        }

        return $auth;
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

        return $this->mapRows($result, ProfileData::fromApiArray(...), 'profile', null);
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
     * @param  (callable(mixed, Throwable): void)|null  $on_invalid  Called with rows that can not be mapped; those rows are skipped instead of throwing
     * @return EntryData[]
     */
    public function getEntries(?string $spec = null, array $query = [], ?callable $on_invalid = null): array
    {
        $result = $this->request(
            '/v1/entries'.($spec !== null ? '/'.$spec : '').'.json',
            'GET',
            [
                'query' => $query,
            ],
        );

        return $this->mapRows($result, EntryData::fromApiArray(...), 'entry', $on_invalid);
    }

    /**
     * @param  array<string,mixed>  $query
     * @param  (callable(mixed, Throwable): void)|null  $on_invalid  Called with rows that can not be mapped; those rows are skipped instead of throwing
     * @return TreatmentData[]
     */
    public function getTreatments(array $query = [], ?callable $on_invalid = null): array
    {
        $result = $this->request(
            '/v1/treatments',
            'GET',
            [
                'query' => $query,
            ],
        );

        return $this->mapRows($result, TreatmentData::fromApiArray(...), 'treatment', $on_invalid);
    }

    /**
     * @param  array<string,mixed>  $query
     * @param  (callable(mixed, Throwable): void)|null  $on_invalid  Called with rows that can not be mapped; those rows are skipped instead of throwing
     * @return DeviceStatusData[]
     */
    public function getDeviceStatus(array $query = [], ?callable $on_invalid = null): array
    {
        $result = $this->request(
            '/v1/devicestatus',
            'GET',
            [
                'query' => $query,
            ],
        );

        return $this->mapRows($result, DeviceStatusData::fromApiArray(...), 'device status', $on_invalid);
    }
}

<?php

declare(strict_types=1);

namespace Ccharz\NightscoutPhpApi\Tests;

use Ccharz\NightscoutPhpApi\NightscoutApi;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spatie\Snapshots\MatchesSnapshots;
use Symfony\Component\HttpClient\Exception\ClientException;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Throwable;
use UnexpectedValueException;

final class NightscoutApiTest extends TestCase
{
    use MatchesSnapshots;

    private function getTestDataPath(string $file): string
    {
        return __DIR__.'/__data__/'.$file;
    }

    private function getTestData(string $file): string
    {
        $result = file_get_contents($this->getTestDataPath($file));

        return $result ?: '';
    }

    private function mockResponse(string $response_file): MockResponse
    {
        return new MockResponse($this->getTestData('response_'.$response_file.'.json'));
    }

    /**
     * @param  callable|callable[]|ResponseInterface|ResponseInterface[]|iterable|null  $responseFactory
     */
    private function getApi(callable|iterable|ResponseInterface|null $responseFactory = null): NightscoutApi
    {
        return new NightscoutApi(
            new MockHttpClient($responseFactory),
            'https://nightscout.test',
            'test-code'
        );
    }

    public function test_auth(): void
    {
        $response = $this->mockResponse('v1_verifyauth');

        $api = $this->getApi([$response]);

        $this->assertSame('OK', $api->test()['message']);
        $this->assertSame('https://nightscout.test/api/v1/verifyauth', $response->getRequestUrl());
        $this->assertSame(['api-secret: test-code'], $response->getRequestOptions()['normalized_headers']['api-secret']);
    }

    public function test_auth_unauthorized_throws(): void
    {
        $api = $this->getApi([
            new MockResponse('{"status":200,"message":{"canRead":false,"canWrite":false,"isAdmin":false,"message":"UNAUTHORIZED","rolefound":"NOTFOUND","permissions":"ROLE"}}'),
        ]);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Nightscout did not authorize the token');

        $api->test();
    }

    public function test_http_error_does_not_leak_token(): void
    {
        $api = $this->getApi([
            new MockResponse('', ['http_code' => 401]),
        ]);

        try {
            $api->test();
            $this->fail('Expected ClientException');
        } catch (ClientException $clientException) {
            $this->assertStringNotContainsString('test-code', (string) $clientException);
        }
    }

    public function test_transport_error_does_not_leak_token(): void
    {
        $api = $this->getApi([
            new MockResponse('', ['error' => 'Could not resolve host']),
        ]);

        try {
            $api->test();
            $this->fail('Expected TransportException');
        } catch (TransportException $transportException) {
            $this->assertStringNotContainsString('test-code', (string) $transportException);
        }
    }

    public function test_debug_info_hides_token(): void
    {
        $this->assertStringNotContainsString('test-code', print_r($this->getApi(), true));
    }

    public function test_get_profiles(): void
    {
        $api = $this->getApi([
            $this->mockResponse('v1_profile'),
        ]);

        $profiles = $api->getProfiles();

        $this->assertMatchesJsonSnapshot($profiles);
        $this->assertMatchesJsonSnapshot($profiles[0]->toApiArray());
    }

    public function test_get_entries(): void
    {
        $api = $this->getApi([
            $this->mockResponse('v1_entries'),
        ]);

        $entries = $api->getEntries();

        $this->assertMatchesJsonSnapshot($entries);
    }

    public function test_get_spec_entries(): void
    {
        $api = $this->getApi([
            $this->mockResponse('v1_sgv_entries'),
        ]);

        $entries = $api->getEntries('sgv');

        $this->assertMatchesJsonSnapshot($entries);
    }

    public function test_store_profile(): void
    {
        $response = new MockResponse('{}');

        $api = $this->getApi([
            $this->mockResponse('v1_profile'),
            $response,
        ]);

        $profile = $api->getProfiles()[0];

        $api->storeProfile($profile);

        $this->assertSame('PUT', $response->getRequestMethod());
        $this->assertSame('https://nightscout.test/api/v1/profile', $response->getRequestUrl());
        $this->assertJsonStringEqualsJsonString((string) json_encode($profile->toApiArray()), $response->getRequestOptions()['body']);
    }

    public function test_delete_profile(): void
    {
        $response = new MockResponse('{}');

        $api = $this->getApi([
            $response,
        ]);

        $api->deleteProfile('67b87ceed41132febd3a6217');

        $this->assertSame('DELETE', $response->getRequestMethod());
        $this->assertSame('https://nightscout.test/api/v1/profile/67b87ceed41132febd3a6217', $response->getRequestUrl());
    }

    public function test_store_response_at(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'nightscout');
        $this->assertIsString($file);

        try {
            $api = new NightscoutApi(
                new MockHttpClient([
                    $this->mockResponse('v1_verifyauth'),
                ]),
                'https://nightscout.test',
                'test-code',
                $file
            );

            $api->test();

            $this->assertJsonStringEqualsJsonFile($this->getTestDataPath('response_v1_verifyauth.json'), (string) file_get_contents($file));
        } finally {
            unlink($file);
        }
    }

    public function test_get_entries_with_invalid_item_throws(): void
    {
        $api = $this->getApi([
            new MockResponse('[1]'),
        ]);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected entry to be an array');

        $api->getEntries();
    }

    public function test_get_profiles_with_invalid_item_throws(): void
    {
        $api = $this->getApi([
            new MockResponse('[1]'),
        ]);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected profile to be an array');

        $api->getProfiles();
    }

    public function test_get_treatments(): void
    {
        $response = $this->mockResponse('v1_treatments');

        $api = $this->getApi([
            $response,
        ]);

        $treatments = $api->getTreatments(['count' => 3]);

        $this->assertSame('https://nightscout.test/api/v1/treatments?count=3', $response->getRequestUrl());
        $this->assertCount(3, $treatments);
        $this->assertMatchesJsonSnapshot($treatments);
    }

    public function test_get_device_status(): void
    {
        $response = $this->mockResponse('v1_devicestatus');

        $api = $this->getApi([
            $response,
        ]);

        $device_status = $api->getDeviceStatus();

        $this->assertSame('https://nightscout.test/api/v1/devicestatus', $response->getRequestUrl());
        $this->assertSame(79.0, $device_status[0]->uploaderBattery);
        $this->assertNull($device_status[0]->pump);
        $this->assertMatchesJsonSnapshot($device_status);
    }

    public function test_get_treatments_with_invalid_item_throws(): void
    {
        $api = $this->getApi([
            new MockResponse('[1]'),
        ]);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected treatment to be an array');

        $api->getTreatments();
    }

    public function test_get_device_status_with_invalid_item_throws(): void
    {
        $api = $this->getApi([
            new MockResponse('[1]'),
        ]);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected device status to be an array');

        $api->getDeviceStatus();
    }

    /**
     * @return array<string, array{Closure(NightscoutApi, callable(mixed, Throwable): void): array<object>, string}>
     */
    public static function invalidRowProvider(): array
    {
        return [
            'entries' => [
                fn (NightscoutApi $api, callable $on_invalid): array => $api->getEntries(on_invalid: $on_invalid),
                '{"dateString":"2025-02-21T18:01:00.000Z","type":"sgv","sgv":179}',
            ],
            'treatments' => [
                fn (NightscoutApi $api, callable $on_invalid): array => $api->getTreatments(on_invalid: $on_invalid),
                '{"eventType":"Note","created_at":"2025-11-28T12:00:00.000Z"}',
            ],
            'device status' => [
                fn (NightscoutApi $api, callable $on_invalid): array => $api->getDeviceStatus(on_invalid: $on_invalid),
                '{"device":"test-phone","created_at":"2025-11-28T12:00:00.000Z"}',
            ],
        ];
    }

    /**
     * @param  Closure(NightscoutApi, callable(mixed, Throwable): void): array<object>  $fetch
     */
    #[DataProvider('invalidRowProvider')]
    public function test_invalid_rows_are_skipped_with_callback(Closure $fetch, string $valid_row): void
    {
        $api = $this->getApi([
            new MockResponse('[1, {"created_at":"not a date","dateString":"not a date"}, '.$valid_row.']'),
        ]);

        $skipped = [];

        $rows = $fetch($api, function (mixed $row) use (&$skipped): void {
            $skipped[] = $row;
        });

        $this->assertCount(1, $rows);
        $this->assertCount(2, $skipped);
        $this->assertSame(1, $skipped[0]);
    }
}

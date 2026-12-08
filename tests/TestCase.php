<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function assertSuccessEnvelope(TestResponse $response, int $status = 200): void
    {
        $response->assertStatus($status);

        $json = $response->json();

        $this->assertTrue($json['success']);
        $this->assertArrayHasKey('message', $json);
        $this->assertArrayHasKey('data', $json);
        $this->assertArrayHasKey('meta', $json);
        $this->assertArrayHasKey('errors', $json);
        $this->assertNull($json['errors']);
        $this->assertArrayNotHasKey('code', $json);
        $this->assertArrayNotHasKey('sub_code', $json);
    }

    protected function assertErrorEnvelope(TestResponse $response, int $status, string $code, ?string $subCode = null): void
    {
        $response->assertStatus($status);

        $json = $response->json();

        $this->assertFalse($json['success']);
        $this->assertNull($json['data']);
        $this->assertNull($json['meta']);
        $this->assertSame($code, $json['code']);
        $this->assertSame($subCode, $json['sub_code']);
        $this->assertArrayHasKey('errors', $json);
        $this->assertArrayHasKey('message', $json);
    }

    protected function assertHasMessage(TestResponse $response): void
    {
        $message = $response->json('message');

        $this->assertIsString($message);
        $this->assertNotSame('', $message);
    }

    /**
     * @param  array<string, mixed>  $expected
     */
    protected function assertJsonExceptMessage(TestResponse $response, array $expected): void
    {
        $json = $response->json();

        $this->assertIsString($json['message'] ?? null);
        $this->assertNotSame('', $json['message']);
        unset($json['message']);
        $this->assertSame($expected, $json);
    }

    protected function assertPaginationMeta(TestResponse $response): void
    {
        $response->assertJsonStructure([
            'meta' => ['current_page', 'per_page', 'total', 'last_page', 'from', 'to'],
        ]);
        $this->assertNull($response->json('errors'));
    }
}

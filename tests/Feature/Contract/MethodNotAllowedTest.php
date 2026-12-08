<?php

namespace Tests\Feature\Contract;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MethodNotAllowedTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unsupported_method_uses_the_error_envelope(): void
    {
        $response = $this->postJson('/api/v1/finance/overview');

        $this->assertErrorEnvelope($response, 405, 'METHOD_NOT_ALLOWED');
        $this->assertHasMessage($response);
    }
}

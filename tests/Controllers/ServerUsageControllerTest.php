<?php

namespace WebduoNederland\BackboneAgent\Tests\Controllers;

use Exception;
use PHPUnit\Framework\Attributes\Test;
use WebduoNederland\BackboneAgent\Actions\GetServerUsage;
use WebduoNederland\BackboneAgent\Tests\TestCase;

class ServerUsageControllerTest extends TestCase
{
    #[Test]
    public function it_returns_the_server_usage(): void
    {
        config()->set('backbone-agent.api_key', '::api-key::');

        $expected = [
            'disk' => [
                'used' => '23.42 GB',
                'used_bytes' => 25146310656,
                'total' => '75.47 GB',
                'total_bytes' => 81032015872,
            ],
            'ram' => [
                'used' => '1.37 GB',
                'used_bytes' => 1468338688,
                'total' => '3.82 GB',
                'total_bytes' => 4102905856,
            ],
        ];

        $this->mock(GetServerUsage::class)
            ->shouldReceive('get')
            ->once()
            ->andReturn($expected);

        $response = $this->withHeader('Authorization', 'Bearer ::api-key::')
            ->getJson('api/backbone/v1/server-usage');

        $response->assertStatus(200)
            ->assertExactJson([
                'success' => true,
                'message' => '',
                'data' => $expected,
            ]);
    }

    #[Test]
    public function it_returns_an_error_when_the_server_usage_cannot_be_retrieved(): void
    {
        config()->set('backbone-agent.api_key', '::api-key::');

        $this->mock(GetServerUsage::class)
            ->shouldReceive('get')
            ->once()
            ->andThrow(new Exception('::exception-message::'));

        $response = $this->withHeader('Authorization', 'Bearer ::api-key::')
            ->getJson('api/backbone/v1/server-usage');

        $response->assertStatus(500)
            ->assertExactJson([
                'success' => false,
                'message' => '::exception-message::',
            ]);
    }
}

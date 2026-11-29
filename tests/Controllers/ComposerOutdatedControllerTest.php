<?php

namespace WebduoNederland\BackboneAgent\Tests\Controllers;

use Exception;
use PHPUnit\Framework\Attributes\Test;
use WebduoNederland\BackboneAgent\Actions\GetOutdatedComposerDependencies;
use WebduoNederland\BackboneAgent\Tests\TestCase;

class ComposerOutdatedControllerTest extends TestCase
{
    #[Test]
    public function it_returns_the_outdated_composer_dependencies(): void
    {
        config()->set('backbone-agent.api_key', '::api-key::');

        $expected = [
            [
                'name' => 'laravel/framework',
                'version' => 'v13.29.0',
                'latest_version' => 'v14.0.1',
                'update_type' => 'major',
            ],
        ];

        $this->mock(GetOutdatedComposerDependencies::class)
            ->shouldReceive('get')
            ->once()
            ->andReturn($expected);

        $response = $this->withHeader('Authorization', 'Bearer ::api-key::')
            ->getJson('api/backbone/v1/composer-outdated');

        $response->assertStatus(200)
            ->assertExactJson([
                'success' => true,
                'message' => '',
                'data' => $expected,
            ]);
    }

    #[Test]
    public function it_returns_an_error_when_the_outdated_composer_dependencies_cannot_be_retrieved(): void
    {
        config()->set('backbone-agent.api_key', '::api-key::');

        $this->mock(GetOutdatedComposerDependencies::class)
            ->shouldReceive('get')
            ->once()
            ->andThrow(new Exception('::exception-message::'));

        $response = $this->withHeader('Authorization', 'Bearer ::api-key::')
            ->getJson('api/backbone/v1/composer-outdated');

        $response->assertStatus(500)
            ->assertExactJson([
                'success' => false,
                'message' => '::exception-message::',
            ]);
    }
}

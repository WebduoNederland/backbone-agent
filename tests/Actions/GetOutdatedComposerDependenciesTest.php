<?php

namespace WebduoNederland\BackboneAgent\Tests\Actions;

use Exception;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use WebduoNederland\BackboneAgent\Actions\GetOutdatedComposerDependencies;
use WebduoNederland\BackboneAgent\Enums\ComposerUpdateType;
use WebduoNederland\BackboneAgent\Tests\TestCase;

class GetOutdatedComposerDependenciesTest extends TestCase
{
    #[Test]
    public function it_returns_the_outdated_composer_dependencies(): void
    {
        config()->set('backbone-agent.composer.binary_path', '::composer-binary-path::');

        Process::fake([
            '*' => Process::result(output: (string) json_encode([
                'installed' => [
                    ['name' => 'laravel/framework', 'version' => 'v13.29.0', 'latest' => 'v14.0.1'],
                    ['name' => 'laravel/horizon', 'version' => 'v5.50.1', 'latest' => 'v5.52.0'],
                    ['name' => 'spatie/db-dumper', 'version' => '4.1.1', 'latest' => '4.1.2'],
                ],
            ])),
        ]);

        $this->assertSame([
            ['name' => 'laravel/framework', 'version' => 'v13.29.0', 'latest_version' => 'v14.0.1', 'update_type' => ComposerUpdateType::Major],
            ['name' => 'laravel/horizon', 'version' => 'v5.50.1', 'latest_version' => 'v5.52.0', 'update_type' => ComposerUpdateType::Minor],
            ['name' => 'spatie/db-dumper', 'version' => '4.1.1', 'latest_version' => '4.1.2', 'update_type' => ComposerUpdateType::Patch],
        ], app(GetOutdatedComposerDependencies::class)->get());

        Process::assertRan(fn (PendingProcess $process): bool => $process->command === ['::composer-binary-path::', 'outdated', '--direct', '--format=json', '--no-interaction', '--no-ansi', '--working-dir='.base_path()]);
    }

    #[Test]
    public function it_throws_an_exception_when_composer_fails(): void
    {
        Process::fake([
            '*' => Process::result(errorOutput: '::error-output::', exitCode: 1),
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unable to get the outdated Composer dependencies: ::error-output::');

        app(GetOutdatedComposerDependencies::class)->get();
    }

    #[Test]
    public function it_throws_an_exception_when_the_output_cannot_be_parsed(): void
    {
        Process::fake([
            '*' => Process::result(output: '::output::'),
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unable to parse the output of composer outdated!');

        app(GetOutdatedComposerDependencies::class)->get();
    }
}

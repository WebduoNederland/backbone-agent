<?php

namespace WebduoNederland\BackboneAgent\Tests\Pipelines\ServerUsage;

use Exception;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use WebduoNederland\BackboneAgent\Pipelines\ServerUsage\RamUsagePipeline;
use WebduoNederland\BackboneAgent\Tests\TestCase;

class RamUsagePipelineTest extends TestCase
{
    #[Test]
    public function it_adds_the_ram_usage_and_continues_the_pipeline(): void
    {
        Process::fake([
            '*' => Process::result(output: implode("\n", [
                '               total        used        free      shared  buff/cache   available',
                'Mem:      4102905856  1234567168   234567168     1234567  2633771520  2634567168',
                'Swap:              0           0           0',
                '',
            ])),
        ]);

        $result = app(RamUsagePipeline::class)->handle(['::existing::' => true], fn (array $usage): array => $usage);

        $this->assertSame([
            '::existing::' => true,
            'ram' => [
                'used' => '1.37 GB',
                'used_bytes' => 1468338688,
                'total' => '3.82 GB',
                'total_bytes' => 4102905856,
            ],
        ], $result);

        Process::assertRan(fn (PendingProcess $process): bool => $process->command === ['free', '-b'] && $process->environment === ['LC_ALL' => 'C']);
    }

    #[Test]
    public function it_throws_an_exception_when_free_fails(): void
    {
        Process::fake([
            '*' => Process::result(errorOutput: '::error-output::', exitCode: 1),
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unable to get the RAM usage: ::error-output::');

        app(RamUsagePipeline::class)->handle([], fn (array $usage): array => $usage);
    }

    #[Test]
    public function it_throws_an_exception_when_the_output_cannot_be_parsed(): void
    {
        Process::fake([
            '*' => Process::result(output: '::output::'),
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unable to parse the output of free!');

        app(RamUsagePipeline::class)->handle([], fn (array $usage): array => $usage);
    }
}

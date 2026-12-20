<?php

namespace WebduoNederland\BackboneAgent\Tests\Pipelines\ServerUsage;

use Exception;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use WebduoNederland\BackboneAgent\Pipelines\ServerUsage\DiskUsagePipeline;
use WebduoNederland\BackboneAgent\Tests\TestCase;

class DiskUsagePipelineTest extends TestCase
{
    #[Test]
    public function it_adds_the_disk_usage_and_continues_the_pipeline(): void
    {
        Process::fake([
            '*' => Process::result(output: "  1B-blocks        Used\n81032015872 25146310656\n"),
        ]);

        $result = app(DiskUsagePipeline::class)->handle(['::existing::' => true], fn (array $usage): array => $usage);

        $this->assertSame([
            '::existing::' => true,
            'disk' => [
                'used' => '23.42 GB',
                'used_bytes' => 25146310656,
                'total' => '75.47 GB',
                'total_bytes' => 81032015872,
            ],
        ], $result);

        Process::assertRan(fn (PendingProcess $process): bool => $process->command === ['df', '-B1', '--output=size,used', base_path()]);
    }

    #[Test]
    public function it_throws_an_exception_when_df_fails(): void
    {
        Process::fake([
            '*' => Process::result(errorOutput: '::error-output::', exitCode: 1),
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unable to get the disk usage: ::error-output::');

        app(DiskUsagePipeline::class)->handle([], fn (array $usage): array => $usage);
    }

    #[Test]
    public function it_throws_an_exception_when_the_output_cannot_be_parsed(): void
    {
        Process::fake([
            '*' => Process::result(output: "  1B-blocks        Used\n"),
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unable to parse the output of df!');

        app(DiskUsagePipeline::class)->handle([], fn (array $usage): array => $usage);
    }
}

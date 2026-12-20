<?php

namespace WebduoNederland\BackboneAgent\Tests\Actions;

use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use WebduoNederland\BackboneAgent\Actions\GetServerUsage;
use WebduoNederland\BackboneAgent\Tests\TestCase;

class GetServerUsageTest extends TestCase
{
    #[Test]
    public function it_returns_the_disk_and_ram_usage(): void
    {
        Process::fake([
            "'df' *" => Process::result(output: "  1B-blocks        Used\n81032015872 25146310656\n"),
            "'free' *" => Process::result(output: implode("\n", [
                '               total        used        free      shared  buff/cache   available',
                'Mem:      4102905856  1234567168   234567168     1234567  2633771520  2634567168',
                'Swap:              0           0           0',
                '',
            ])),
        ]);

        $this->assertSame([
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
        ], app(GetServerUsage::class)->get());
    }
}

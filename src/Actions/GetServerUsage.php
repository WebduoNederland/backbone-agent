<?php

namespace WebduoNederland\BackboneAgent\Actions;

use Illuminate\Pipeline\Pipeline;
use WebduoNederland\BackboneAgent\Pipelines\ServerUsage\DiskUsagePipeline;
use WebduoNederland\BackboneAgent\Pipelines\ServerUsage\RamUsagePipeline;

class GetServerUsage
{
    public function get(): array
    {
        return app(Pipeline::class)
            ->send([])
            ->through([
                DiskUsagePipeline::class,
                RamUsagePipeline::class,
            ])
            ->thenReturn();
    }
}

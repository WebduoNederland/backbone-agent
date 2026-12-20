<?php

namespace WebduoNederland\BackboneAgent\Pipelines\ServerUsage;

use Closure;
use Exception;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

class DiskUsagePipeline
{
    public function handle(array $usage, Closure $next): mixed
    {
        $result = Process::run(['df', '-B1', '--output=size,used', base_path()]);

        if ($result->failed()) {
            throw new Exception('Unable to get the disk usage: '.trim($result->errorOutput()));
        }

        $values = Str::of($result->output())
            ->trim()
            ->afterLast("\n")
            ->squish()
            ->explode(' ');

        if ($values->count() !== 2 || ! $values->every(fn (string $value): bool => ctype_digit($value))) {
            throw new Exception('Unable to parse the output of df!');
        }

        $total = (int) $values->get(0);
        $used = (int) $values->get(1);

        $usage['disk'] = [
            'used' => Number::fileSize($used, 2),
            'used_bytes' => $used,
            'total' => Number::fileSize($total, 2),
            'total_bytes' => $total,
        ];

        return $next($usage);
    }
}

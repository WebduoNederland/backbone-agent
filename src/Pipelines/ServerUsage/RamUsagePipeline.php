<?php

namespace WebduoNederland\BackboneAgent\Pipelines\ServerUsage;

use Closure;
use Exception;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

class RamUsagePipeline
{
    public function handle(array $usage, Closure $next): mixed
    {
        $result = Process::env(['LC_ALL' => 'C'])->run(['free', '-b']);

        if ($result->failed()) {
            throw new Exception('Unable to get the RAM usage: '.trim($result->errorOutput()));
        }

        $line = Str::of($result->output())
            ->explode("\n")
            ->first(fn (string $line): bool => str_starts_with($line, 'Mem:'));

        $values = Str::of((string) $line)
            ->squish()
            ->explode(' ');

        $total = (string) $values->get(1);
        $available = (string) $values->get(6);

        if (! ctype_digit($total) || ! ctype_digit($available)) {
            throw new Exception('Unable to parse the output of free!');
        }

        $used = (int) $total - (int) $available;

        $usage['ram'] = [
            'used' => Number::fileSize($used, 2),
            'used_bytes' => $used,
            'total' => Number::fileSize((int) $total, 2),
            'total_bytes' => (int) $total,
        ];

        return $next($usage);
    }
}

<?php

namespace WebduoNederland\BackboneAgent\Actions;

use Exception;
use Illuminate\Support\Facades\Process;
use WebduoNederland\BackboneAgent\Enums\ComposerUpdateType;

class GetOutdatedComposerDependencies
{
    public function get(): array
    {
        $result = Process::run([
            config()->string('backbone-agent.composer.binary_path'),
            'outdated',
            '--direct',
            '--format=json',
            '--no-interaction',
            '--no-ansi',
            '--working-dir='.base_path(),
        ]);

        if ($result->failed()) {
            throw new Exception('Unable to get the outdated Composer dependencies: '.trim($result->errorOutput()));
        }

        $output = json_decode($result->output(), true);

        if (! is_array($output)) {
            throw new Exception('Unable to parse the output of composer outdated!');
        }

        /** @var array<int, array{name: string, version: string, latest: string}> $packages */
        $packages = $output['installed'] ?? [];

        $dependencies = [];

        foreach ($packages as $package) {
            $updateType = null;

            // Dev versions (dev-main, 1.x-dev) have no comparable version number, so the update type stays unknown
            if (
                preg_match('/^v?(\d+)\.(\d+)/i', $package['version'], $current) === 1
                && preg_match('/^v?(\d+)\.(\d+)/i', $package['latest'], $latest) === 1
            ) {
                $updateType = match (true) {
                    (int) $current[1] !== (int) $latest[1] => ComposerUpdateType::Major,
                    (int) $current[2] !== (int) $latest[2] => ComposerUpdateType::Minor,
                    default => ComposerUpdateType::Patch,
                };
            }

            $dependencies[] = [
                'name' => $package['name'],
                'version' => $package['version'],
                'latest_version' => $package['latest'],
                'update_type' => $updateType,
            ];
        }

        return $dependencies;
    }
}

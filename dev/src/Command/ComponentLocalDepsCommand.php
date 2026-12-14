<?php
/**
 * Copyright 2026 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Google\Cloud\Dev\Command;

use InvalidArgumentException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Generates a component's composer-local.json with path repositories for all
 * direct and transitive sibling dependencies in this monorepo.
 *
 * @internal
 */
class ComponentLocalDepsCommand extends Command
{
    public function __construct(private string $rootPath)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('component:local-deps')
            ->setDescription('Generate composer-local.json with local path repositories for sibling dependencies')
            ->addArgument('component', InputArgument::REQUIRED, 'Component directory name (e.g. Gax, Core, Spanner)')
            ->addOption(
                'strict',
                null,
                InputOption::VALUE_NONE,
                'Use exact versions from each sibling component\'s VERSION file instead of <major>.100 / 0.<minor>.100'
            )
            ->addOption(
                'output',
                'o',
                InputOption::VALUE_REQUIRED,
                'Output filename inside the component directory',
                'composer-local.json'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $component = trim((string) $input->getArgument('component'), '/');
        $strict = (bool) $input->getOption('strict');
        $outputFile = (string) $input->getOption('output');

        $root = rtrim($this->rootPath, '/');
        $componentDir = $root . '/' . $component;
        $composerPath = $componentDir . '/composer.json';
        if (!file_exists($composerPath)) {
            throw new InvalidArgumentException(sprintf('composer.json not found for component "%s".', $component));
        }

        $composerJson = $this->readJson($composerPath);
        $siblings = $this->loadSiblingPackages($root, $strict);
        $localDeps = $this->resolveLocalDependencies($component, $composerJson, $siblings);

        if ($localDeps !== []) {
            $repositories = [];
            foreach ($localDeps as $pkgName => $info) {
                $output->writeln(sprintf(
                    'Use local package %s as %s:%s in %s',
                    $info['dir'],
                    $pkgName,
                    $info['version'],
                    $component
                ));

                $repoKey = str_contains($pkgName, '/') ? explode('/', $pkgName, 2)[1] : $pkgName;
                $repositories[$repoKey] = [
                    'type' => 'path',
                    'url' => '../' . $info['dir'],
                    'options' => [
                        'versions' => [$pkgName => $info['version']],
                    ],
                    'canonical' => false,
                ];
            }

            if (isset($composerJson['repositories']) && array_is_list($composerJson['repositories'])) {
                $composerJson['repositories'] = array_merge(
                    $composerJson['repositories'],
                    array_values($repositories)
                );
            } else {
                $composerJson['repositories'] = array_merge(
                    $composerJson['repositories'] ?? [],
                    $repositories
                );
            }
        }

        file_put_contents(
            $componentDir . '/' . $outputFile,
            json_encode($composerJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL
        );

        return Command::SUCCESS;
    }

    /**
     * @return array<string, array{dir: string, version: string, require: string[]}>
     */
    private function loadSiblingPackages(string $root, bool $strict): array
    {
        $siblings = [];
        foreach (glob($root . '/[A-Z]*/composer.json') ?: [] as $composerPath) {
            $dir = basename(dirname($composerPath));
            $versionPath = $root . '/' . $dir . '/VERSION';
            if (!file_exists($versionPath)) {
                continue;
            }

            $json = $this->readJson($composerPath);
            $name = $json['name'] ?? null;
            if (!is_string($name) || $name === '') {
                continue;
            }

            $rawVersion = trim((string) file_get_contents($versionPath));
            $siblings[$name] = [
                'dir' => $dir,
                'version' => $strict ? $rawVersion : $this->toLocalVersion($rawVersion),
                'require' => array_keys($json['require'] ?? []),
            ];
        }

        return $siblings;
    }

    /**
     * @param array<string, mixed> $composerJson
     * @param array<string, array{dir: string, version: string, require: string[]}> $siblings
     * @return array<string, array{dir: string, version: string, require: string[]}>
     */
    private function resolveLocalDependencies(string $component, array $composerJson, array $siblings): array
    {
        $resolved = [];
        $queue = array_keys(($composerJson['require'] ?? []) + ($composerJson['require-dev'] ?? []));

        while ($queue !== []) {
            $dep = array_shift($queue);
            if (!isset($siblings[$dep]) || isset($resolved[$dep]) || $siblings[$dep]['dir'] === $component) {
                continue;
            }

            $resolved[$dep] = $siblings[$dep];
            foreach ($siblings[$dep]['require'] as $transitiveDep) {
                if (!isset($resolved[$transitiveDep])) {
                    $queue[] = $transitiveDep;
                }
            }
        }

        return $resolved;
    }

    private function toLocalVersion(string $version): string
    {
        $parts = explode('.', $version);
        $major = $parts[0] ?? '1';
        $minor = explode('-', $parts[1] ?? '0', 2)[0];

        return $major === '0' ? sprintf('0.%s.100', $minor) : sprintf('%s.100', $major);
    }

    /**
     * @return array<string, mixed>
     */
    private function readJson(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException(sprintf('Invalid JSON in "%s".', $path));
        }

        return $decoded;
    }
}

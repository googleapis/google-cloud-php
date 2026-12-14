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

namespace Google\Cloud\Dev\Tests\Unit\Command;

use Google\Cloud\Dev\Command\ComponentLocalDepsCommand;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

/**
 * @group dev
 */
class ComponentLocalDepsCommandTest extends TestCase
{
    private string $tmpRoot;

    protected function setUp(): void
    {
        $this->tmpRoot = sys_get_temp_dir() . '/gcp-local-deps-' . uniqid('', true);
        mkdir($this->tmpRoot, 0777, true);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->tmpRoot);
    }

    public function testResolvesDirectAndTransitiveSiblingDependencies(): void
    {
        $this->addComponent('Jwt', 'firebase/php-jwt', '7.3.0');
        $this->addComponent('Auth', 'google/auth', '1.56.0', ['firebase/php-jwt' => '^7.0']);
        $this->addComponent('LongRunning', 'google/longrunning', '0.9.1');
        $this->addComponent('DevOnly', 'google/dev-only', '1.0.0');
        $this->addComponent(
            'Gax',
            'google/gax',
            '1.51.2',
            ['google/auth' => '^1.56.1', 'google/longrunning' => '~0.4'],
            ['google/dev-only' => '^1.0']
        );
        $this->addComponent(
            'Spanner',
            'google/cloud-spanner',
            '2.0.0',
            ['google/gax' => '^1.38']
        );

        $tester = new CommandTester(new ComponentLocalDepsCommand($this->tmpRoot));
        $tester->execute(['component' => 'Spanner']);

        $local = json_decode((string) file_get_contents($this->tmpRoot . '/Spanner/composer-local.json'), true);

        $this->assertEquals([
            'gax' => [
                'type' => 'path',
                'url' => '../Gax',
                'options' => ['versions' => ['google/gax' => '1.100']],
                'canonical' => false,
            ],
            'auth' => [
                'type' => 'path',
                'url' => '../Auth',
                'options' => ['versions' => ['google/auth' => '1.100']],
                'canonical' => false,
            ],
            'longrunning' => [
                'type' => 'path',
                'url' => '../LongRunning',
                'options' => ['versions' => ['google/longrunning' => '0.9.100']],
                'canonical' => false,
            ],
            'php-jwt' => [
                'type' => 'path',
                'url' => '../Jwt',
                'options' => ['versions' => ['firebase/php-jwt' => '7.100']],
                'canonical' => false,
            ],
        ], $local['repositories']);
        // Transitive require-dev dependencies are not added.
        $this->assertArrayNotHasKey('dev-only', $local['repositories']);
    }

    public function testStrictModeUsesExactVersions(): void
    {
        $this->addComponent('Auth', 'google/auth', '1.56.1');
        $this->addComponent('LongRunning', 'google/longrunning', '0.9.1');
        $this->addComponent('Gax', 'google/gax', '1.52.0', [
            'google/auth' => '^1.56.1',
            'google/longrunning' => '~0.4',
        ]);

        $tester = new CommandTester(new ComponentLocalDepsCommand($this->tmpRoot));
        $tester->execute(['component' => 'Gax', '--strict' => true]);

        $local = json_decode((string) file_get_contents($this->tmpRoot . '/Gax/composer-local.json'), true);

        $this->assertSame('1.56.1', $local['repositories']['auth']['options']['versions']['google/auth']);
        $this->assertSame('0.9.1', $local['repositories']['longrunning']['options']['versions']['google/longrunning']);
    }

    public function testIncludesDirectRequireDevSiblingDependencies(): void
    {
        $this->addComponent('CloudCommonProtos', 'google/cloud-common-protos', '1.1.0');
        $this->addComponent('Core', 'google/cloud-core', '1.75.0', [], [
            'google/cloud-common-protos' => '^1.0',
        ]);

        $tester = new CommandTester(new ComponentLocalDepsCommand($this->tmpRoot));
        $tester->execute(['component' => 'Core']);

        $local = json_decode((string) file_get_contents($this->tmpRoot . '/Core/composer-local.json'), true);

        $this->assertArrayHasKey('cloud-common-protos', $local['repositories']);
        $this->assertSame('../CloudCommonProtos', $local['repositories']['cloud-common-protos']['url']);
    }

    public function testComponentWithNoSiblingDependenciesOmitsRepositories(): void
    {
        $this->addComponent('Jwt', 'firebase/php-jwt', '7.3.0', ['php' => '^8.1']);

        $tester = new CommandTester(new ComponentLocalDepsCommand($this->tmpRoot));
        $tester->execute(['component' => 'Jwt']);

        $local = json_decode((string) file_get_contents($this->tmpRoot . '/Jwt/composer-local.json'), true);
        $this->assertArrayNotHasKey('repositories', $local);
    }

    public function testThrowsWhenComponentComposerJsonMissing(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('composer.json not found for component "Missing".');

        $tester = new CommandTester(new ComponentLocalDepsCommand($this->tmpRoot));
        $tester->execute(['component' => 'Missing']);
    }

    private function addComponent(
        string $dir,
        string $name,
        string $version,
        array $require = [],
        array $requireDev = []
    ): void {
        $path = $this->tmpRoot . '/' . $dir;
        mkdir($path, 0777, true);
        file_put_contents($path . '/VERSION', $version . PHP_EOL);
        $composer = ['name' => $name];
        if ($require !== []) {
            $composer['require'] = $require;
        }
        if ($requireDev !== []) {
            $composer['require-dev'] = $requireDev;
        }
        file_put_contents($path . '/composer.json', json_encode($composer, JSON_PRETTY_PRINT));
    }
}

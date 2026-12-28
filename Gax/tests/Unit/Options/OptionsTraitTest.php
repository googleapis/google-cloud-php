<?php
/*
 * Copyright 2023 Google LLC
 * All rights reserved.
 *
 * Redistribution and use in source and binary forms, with or without
 * modification, are permitted provided that the following conditions are
 * met:
 *
 *     * Redistributions of source code must retain the above copyright
 * notice, this list of conditions and the following disclaimer.
 *     * Redistributions in binary form must reproduce the above
 * copyright notice, this list of conditions and the following disclaimer
 * in the documentation and/or other materials provided with the
 * distribution.
 *     * Neither the name of Google Inc. nor the names of its
 * contributors may be used to endorse or promote products derived from
 * this software without specific prior written permission.
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 * A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 * OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 * LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 * DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 * THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 * (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 */

namespace Google\ApiCore\Tests\Unit\Options;

use ArrayAccess;
use BadMethodCallException;
use Google\ApiCore\Options\OptionsTrait;
use Google\ApiCore\ValidationException;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use TypeError;

class OptionsTraitTest extends TestCase
{
    use ProphecyTrait;

    public function testSparseToArrayOmitsUnsetAndIncludeDefaultsRestoresAll()
    {
        $options = $this->newStub([
            'option3' => 'foo',
            'option4' => 'bar',
        ]);

        $this->assertSame([], $options->toArray());
        $this->assertSame([
            'option1' => null,
            'option2' => null,
            'flag' => false,
            'items' => [],
            'file' => null,
        ], $options->toArray(true));
    }

    public function testToArrayPreservesExplicitNullFalseAndEmptyArray()
    {
        $options = $this->newStub([
            'option1' => null,
            'flag' => false,
            'items' => [],
        ]);

        $this->assertSame([
            'option1' => null,
            'flag' => false,
            'items' => [],
        ], $options->toArray());
    }

    public function testInvalidTypesThrowException()
    {
        $this->expectException(TypeError::class);
        $this->expectExceptionMessage('Cannot assign string to property ArrayAccess@anonymous::$option2 of type ?int');

        $this->newStub([
            'option1' => 123,   // this is okay because it is cast to a string
            'option2' => 'bar', // this will throw an exception
        ]);
    }

    public function testArrayGet()
    {
        $options = $this->newStub(['option1' => 'abc']);
        $this->assertEquals('abc', $options['option1']);
    }

    public function testArrayIsset()
    {
        $options = $this->newStub(['option1' => 'abc']);
        $this->assertTrue(isset($options['option1']));
        $this->assertFalse(isset($options['option2'])); // valid option
        $this->assertFalse(isset($options['option3'])); // invalid option
    }

    public function testArraySetThrowsException()
    {
        $this->expectException(BadMethodCallException::class);
        $options = $this->newStub([]);
        $options['option1'] = 'abc';
    }

    public function testArrayUnsetThrowsException()
    {
        $this->expectException(BadMethodCallException::class);
        $options = $this->newStub([]);
        unset($options['option1']);
    }

    public function testInvalidFilePathThrowsException()
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Could not find specified file: does/not/exist.php');
        $this->newStub(['file' => 'does/not/exist.php']);
    }

    public function testValidateFileExists()
    {
        $options = $this->newStub(['option1' => 'foo', 'file' => __FILE__]);
        $this->assertEquals(__FILE__, $options['file']);
    }

    private function newStub(array $options)
    {
        return new class($options) implements ArrayAccess {
            use OptionsTrait;

            private ?string $option1;
            private ?int $option2;
            private bool $flag;
            private array $items;
            private ?string $file;

            public function __construct(array $options)
            {
                if (array_key_exists('option1', $options)) {
                    $this->option1 = $options['option1'];
                }
                if (array_key_exists('option2', $options)) {
                    $this->option2 = $options['option2'];
                }
                if (array_key_exists('flag', $options)) {
                    $this->flag = $options['flag'];
                }
                if (array_key_exists('items', $options)) {
                    $this->items = $options['items'];
                }
                if (array_key_exists('file', $options)) {
                    $this->setFile($options['file']);
                }
            }

            private function setFile(?string $file)
            {
                if (!is_null($file)) {
                    self::validateFileExists($file);
                }
                $this->file = $file;
            }
        };
    }
}

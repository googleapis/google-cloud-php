<?php
/**
 * Copyright 2016 Google Inc.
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

namespace Google\Cloud\Core\Tests\Unit\Upload;

use Google\Cloud\Core\RequestWrapper;
use Google\Cloud\Core\Upload\MultipartUploader;
use GuzzleHttp\Psr7;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Psr\Http\Message\RequestInterface;

/**
 * @group core
 * @group upload
 */
class MultipartUploaderTest extends TestCase
{
    use ProphecyTrait;

    public function testUploadsData()
    {
        $requestWrapper = $this->prophesize(RequestWrapper::class);
        $stream = Utils::streamFor('abcd');
        $successBody = '{"canI":"kickIt"}';
        $response = new Response(200, [], $successBody);

        $requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->willReturn($response);

        $uploader = new MultipartUploader(
            $requestWrapper->reveal(),
            $stream,
            'http://www.example.com'
        );

        $this->assertEquals(json_decode($successBody, true), $uploader->upload());
    }

    public function testUploadsAsyncData()
    {
        $requestWrapper = $this->prophesize(RequestWrapper::class);
        $stream = Utils::streamFor('abcd');
        $successBody = '{"canI":"kickIt"}';
        $response = new Response(200, [], $successBody);
        $promise = Create::promiseFor($response);

        $requestWrapper->sendAsync(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->willReturn($promise);

        $uploader = new MultipartUploader(
            $requestWrapper->reveal(),
            $stream,
            'http://www.example.com'
        );

        $actualPromise = $uploader->uploadAsync();
        $actualPromise->wait();
        $this->assertInstanceOf(PromiseInterface::class, $actualPromise);
        $this->assertEquals(
            json_decode($successBody, true),
            $actualPromise->wait()
        );
    }

    public function testUploadsWithCustomHeaders()
    {
        $customHeaders = [
            'X-Goog-Custom-Header' => 'custom-value',
            'User-Agent' => 'custom-ua'
        ];

        $requestWrapper = $this->prophesize(RequestWrapper::class);
        $stream = Utils::streamFor('abcd');
        $successBody = '{"canI":"kickIt"}';
        $response = new Response(200, [], $successBody);

        $requestWrapper->send(
            Argument::that(function (RequestInterface $request) use ($customHeaders) {
                foreach ($customHeaders as $key => $value) {
                    if ($request->getHeaderLine($key) !== $value) {
                        return false;
                    }
                }

                $contentType = $request->getHeaderLine('Content-Type');
                return preg_match('/^multipart\/related; boundary=[0-9a-f]{32}$/', $contentType) === 1;
            }),
            Argument::type('array')
        )->willReturn($response);

        $uploader = new MultipartUploader(
            $requestWrapper->reveal(),
            $stream,
            'http://www.example.com',
            [
                'restOptions' => [
                    'headers' => $customHeaders
                ]
            ]
        );

        $this->assertEquals(json_decode($successBody, true), $uploader->upload());
    }

    public function testUsesRandomBoundaryPerRequest()
    {
        $boundaries = [];
        $requestWrapper = $this->prophesize(RequestWrapper::class);
        $requestWrapper->send(
            Argument::that(function (RequestInterface $request) use (&$boundaries) {
                $contentType = $request->getHeaderLine('Content-Type');
                $this->assertMatchesRegularExpression(
                    '/^multipart\/related; boundary=([0-9a-f]{32})$/',
                    $contentType
                );
                preg_match('/boundary=([0-9a-f]{32})$/', $contentType, $matches);
                $boundary = $matches[1];
                $this->assertNotEquals('boundary', $boundary);

                $body = (string) $request->getBody();
                $this->assertStringContainsString('--' . $boundary . "\r\n", $body);
                $this->assertStringContainsString('--' . $boundary . "--\r\n", $body);

                $boundaries[] = $boundary;
                return true;
            }),
            Argument::type('array')
        )->willReturn(new Response(200, [], '{}'));

        $uploader1 = new MultipartUploader(
            $requestWrapper->reveal(),
            Utils::streamFor("data\r\n--boundary\r\ninjected"),
            'http://www.example.com'
        );
        $uploader2 = new MultipartUploader(
            $requestWrapper->reveal(),
            Utils::streamFor('other-data'),
            'http://www.example.com'
        );

        $uploader1->upload();
        $uploader2->upload();

        $this->assertCount(2, $boundaries);
        $this->assertNotEquals($boundaries[0], $boundaries[1]);
    }

    /**
     * @dataProvider streamSizes
     */
    public function testStreamWithoutSizeDoesNotReceiveContentLengthHeader($stream, $shouldContentLengthExist)
    {
        $requestWrapper = $this->prophesize(RequestWrapper::class);
        $requestWrapper->send(
            Argument::that(
                function (RequestInterface $request) use ($shouldContentLengthExist) {
                    $this->assertEquals($request->hasHeader('Content-Length'), $shouldContentLengthExist);

                    foreach ($request->getHeader('Content-Length') as $value) {
                        $this->assertIsString($value);
                    }

                    return true;
                }
            ),
            Argument::type('array')
        )->willReturn(new Response(200, [], '{}'));

        $uploader = new MultipartUploader(
            $requestWrapper->reveal(),
            $stream,
            'http://www.example.com'
        );

        $uploader->upload();
    }

    public function streamSizes()
    {
        return [
            'stream has an unknown size' => [$this->createStreamWithSizeOf(null), false],
            'stream has an known size' => [$this->createStreamWithSizeOf(5), true],
        ];
    }

    private function createStreamWithSizeOf($size)
    {
        $stream = $this->prophesize(Psr7\Stream::class);
        $stream->getSize()
            ->willReturn($size);
        $stream->isReadable()
            ->willReturn(true);
        $stream->isSeekable()
            ->willReturn(true);

        return $stream->reveal();
    }
}

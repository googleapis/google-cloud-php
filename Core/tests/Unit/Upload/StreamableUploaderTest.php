<?php
/**
 * Copyright 2017 Google Inc.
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

use Google\Cloud\Core\Exception\GoogleException;
use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\Core\RequestWrapper;
use Google\Cloud\Core\Upload\StreamableUploader;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\BufferStream;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Prophecy\Argument;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamInterface;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @group core
 * @group upload
 */
class StreamableUploaderTest extends TestCase
{
    use ProphecyTrait;

    private $requestWrapper;
    private $stream;
    private $successBody;

    public function setUp(): void
    {
        $this->requestWrapper = $this->prophesize(RequestWrapper::class);
        $this->stream = new BufferStream(16);
        $this->successBody = '{"canI":"kickIt"}';
    }

    public function testStreamingWrites()
    {
        $resumeResponse = new Response(200, ['Location' => 'http://www.example.com/resume'], $this->successBody);
        $this->requestWrapper->send(
            Argument::that(function ($request) {
                return (string) $request->getUri() == 'http://www.example.com';
            }),
            Argument::type('array')
        )->willReturn($resumeResponse);

        $uploadResponse = new Response(200, [], $this->successBody);
        $upload = $this->requestWrapper->send(
            Argument::that(function ($request) {
                return (string) $request->getUri() == 'http://www.example.com/resume';
            }),
            Argument::type('array')
        )->willReturn($uploadResponse);

        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com',
            ['chunkSize' => 16]
        );

        // write some data smaller than the chunk size
        $this->stream->write("0123456789");

        // write some more data that will put us over the chunk size.
        $this->stream->write("more text");

        $uploader->upload(16);
        $upload->shouldHaveBeenCalledTimes(1);

        // finish the upload
        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
        $upload->shouldHaveBeenCalledTimes(2);
    }

    public function testUploadsData()
    {
        $response = new Response(200, ['Location' => 'http://www.example.com/resume'], $this->successBody);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->willReturn($response)->shouldBeCalled();

        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
    }

    public function testGetResumeUri()
    {
        $resumeUri = 'http://www.example.com/resume';
        $response = new Response(200, ['Location' => $resumeUri]);

        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::type('array')
        )->willReturn($response)->shouldBeCalled();

        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        $this->assertEquals($resumeUri, $uploader->getResumeUri());
    }

    public function testThrowsExceptionWithFailedUpload()
    {
        $resumeUri = 'http://www.example.com/resume';
        $resumeUriResponse = new Response(200, ['Location' => $resumeUri]);
        $requestException = RequestException::create(
            new Request('PUT', $resumeUri),
            new Response(500)
        );
        $serviceException = new ServiceException(
            $requestException->getMessage(),
            $requestException->getCode(),
            $requestException
        );

        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn($resumeUriResponse)->shouldBeCalledTimes(1);

        $this->requestWrapper->send(
            Argument::which('getMethod', 'PUT'),
            Argument::type('array')
        )->willThrow($serviceException)->shouldBeCalledTimes(1);

        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        try {
            $uploader->upload();
            $this->fail('Expected GoogleException was not thrown.');
        } catch (GoogleException $e) {
            $this->assertSame(
                'Upload failed. Please use getResumeUri() to retrieve the URI to resume your upload.',
                $e->getMessage()
            );
            $this->assertSame(500, $e->getCode());
            $this->assertNull($e->getPrevious());
            $this->assertStringNotContainsString($resumeUri, (string) $e);
            $this->assertSame($resumeUri, $uploader->getResumeUri());
        }
    }

    public function testLastChunkSendsCorrectHeaders()
    {
        $resumeUriResponse = new Response(200, ['Location' => 'http://www.example.com/resume']);
        $response = new Response(200, ['Location' => 'http://www.example.com/resume'], $this->successBody);

        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn($resumeUriResponse)->shouldBeCalled();

        $this->requestWrapper->send(
            Argument::that(function ($request) {
                return $request->getHeader('Content-Length') === ['10'];
            }),
            Argument::type('array')
        )->willReturn($response)->shouldBeCalled();

        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );
        $this->stream->write('0123456789');
        $uploader->upload();
    }

    public function testUploadWithCustomGoogHashHeader()
    {
        $hashValue = 'md5=abc123';
        $resumeUri = 'http://www.example.com/resume';

        $resumeResponse = new Response(200, ['Location' => $resumeUri]);
        $this->requestWrapper->send(
            Argument::type(RequestInterface::class),
            Argument::any()
        )->willReturn($resumeResponse)->shouldBeCalled();

        $uploadResponse = new Response(200, ['Location' => $resumeUri], $this->successBody);
        $this->requestWrapper->send(
            Argument::that(function ($request) use ($resumeUri, $hashValue) {
                return (string) $request->getUri() === $resumeUri
                    && $request->getHeaderLine('X-Goog-Hash') === $hashValue;
            }),
            Argument::any()
        )->willReturn($uploadResponse)->shouldBeCalled();

        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com',
            [
                'restOptions' => [
                    'headers' => [
                        'X-Goog-Hash' => $hashValue,
                        'Other-Header' => 'should-be-ignored'
                    ]
                ]
            ]
        );

        $this->stream->write("some data");

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
    }

    public function testUploadDoesNotSendGoogHashWhenConditionNotMet()
    {
        $hashValue = 'md5=abc123';
        $resumeUri = 'http://www.example.com/resume';

        $resumeResponse = new Response(200, ['Location' => $resumeUri]);
        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn($resumeResponse);

        $uploadResponse = new Response(200, [], $this->successBody);
        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) {
                return !$request->hasHeader('X-Goog-Hash');
            }),
            Argument::type('array')
        )->willReturn($uploadResponse);

        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com',
            [
                'restOptions' => [
                    'headers' => ['X-Goog-Hash' => $hashValue]
                ]
            ]
        );

        $this->stream->write("0123456789ABCDEF");

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload(16));
    }

    public function testUploadSendsGoogHashOnFinalStep()
    {
        $hashValue = 'md5=finalHash';
        $resumeUri = 'http://www.example.com/resume';

        $resumeResponse = new Response(200, ['Location' => $resumeUri]);
        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn($resumeResponse)->shouldBeCalled();

        $uploadResponse = new Response(200, [], $this->successBody);
        $this->requestWrapper->send(
            Argument::that(function (RequestInterface $request) use ($hashValue) {
                return $request->getHeaderLine('X-Goog-Hash') === $hashValue;
            }),
            Argument::type('array')
        )->willReturn($uploadResponse)->shouldBeCalled();

        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com',
            [
                'restOptions' => [
                    'headers' => ['X-Goog-Hash' => $hashValue]
                ]
            ]
        );

        $this->stream->write("final data");

        $this->assertEquals(json_decode($this->successBody, true), $uploader->upload());
    }

    public function testRejects308RangeExceedingWriteSize()
    {
        $resumeUri = 'http://www.example.com/resume';
        $this->requestWrapper->send(
            Argument::which('getMethod', 'POST'),
            Argument::type('array')
        )->willReturn(new Response(200, ['Location' => $resumeUri]));

        $this->requestWrapper->send(
            Argument::which('getMethod', 'PUT'),
            Argument::type('array')
        )->willReturn(new Response(308, ['Range' => 'bytes=0-5']));

        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $this->stream,
            'http://www.example.com'
        );

        $this->stream->write('abcdef');

        $this->expectException(ServiceException::class);
        $this->expectExceptionCode(308);
        $uploader->upload(2);
    }

    public function testThrowsExceptionWhenAttemptsAsyncUpload()
    {
        $this->expectException(GoogleException::class);

        $stream = $this->prophesize(StreamInterface::class);
        $uploader = new StreamableUploader(
            $this->requestWrapper->reveal(),
            $stream->reveal(),
            'http://www.example.com'
        );

        $uploader->uploadAsync();
    }
}

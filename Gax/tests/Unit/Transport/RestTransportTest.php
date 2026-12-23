<?php
/*
 * Copyright 2018 Google LLC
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

namespace Google\ApiCore\Tests\Unit\Transport;

use BadMethodCallException;
use Exception;
use Google\ApiCore\ApiException;
use Google\ApiCore\ApiStatus;
use Google\ApiCore\Call;
use Google\ApiCore\CredentialsWrapper;
use Google\ApiCore\Middleware\RetryMiddleware;
use Google\ApiCore\RequestBuilder;
use Google\ApiCore\ResumableUpload\ResumableUploadTransportInterface;
use Google\ApiCore\RetrySettings;
use Google\ApiCore\Telemetry\SpanAttributes;
use Google\ApiCore\Testing\MockRequest;
use Google\ApiCore\Testing\MockRequestBody;
use Google\ApiCore\Testing\MockResponse;
use Google\ApiCore\Tests\Unit\TestTrait;
use Google\ApiCore\Transport\RestTransport;
use Google\ApiCore\ValidationException;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Google\LongRunning\Operation;
use Google\Protobuf\Any;
use Google\Rpc\ErrorInfo;
use Google\Type\DateTime;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use OpenTelemetry\API\Trace\SpanBuilderInterface;
use OpenTelemetry\API\Trace\SpanInterface;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\API\Trace\TracerProviderInterface;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Argument;
use Psr\Http\Message\RequestInterface;
use ReflectionClass;
use TypeError;
use UnexpectedValueException;

class RestTransportTest extends TestCase
{
    use ProphecyTrait;
    use TestTrait;

    private $call;

    public function setUp(): void
    {
        $this->call = new Call(
            'Testing123',
            MockResponse::class,
            new MockRequest()
        );
    }

    private function getTransport(?callable $httpHandler = null, $apiEndpoint = 'http://www.example.com')
    {
        $request = new Request('POST', $apiEndpoint);
        $requestBuilder = $this->prophesize(RequestBuilder::class);
        $requestBuilder->build(Argument::cetera())
            ->willReturn($request);
        $requestBuilder->getUriTemplate(Argument::cetera())
            ->willReturn(null);
        $requestBuilder->pathExists(Argument::type('string'))
            ->willReturn(true);

        return new RestTransport(
            $requestBuilder->reveal(),
            $httpHandler ?: HttpHandlerFactory::build()
        );
    }

    /**
     * @param $apiEndpoint
     * @dataProvider startUnaryCallDataProvider
     */
    public function testStartUnaryCall($apiEndpoint)
    {
        $expectedRequest = new Request(
            'POST',
            "$apiEndpoint",
            [],
            ''
        );

        $body = ['name' => 'hello', 'number' => 15];

        $httpHandler = function (RequestInterface $request, array $options = []) use ($body, $expectedRequest) {
            $this->assertEquals($expectedRequest, $request);
            return Create::promiseFor(
                new Response(
                    200,
                    [],
                    json_encode($body)
                )
            );
        };

        $response = $this->getTransport($httpHandler, $apiEndpoint)
            ->startUnaryCall($this->call, [])
            ->wait();

        $this->assertEquals($body['name'], $response->getName());
        $this->assertEquals($body['number'], $response->getNumber());
    }

    public function startUnaryCallDataProvider()
    {
        return [
            ['www.example.com'],
            ['www.example.com:443'],
            ['www.example.com:447'],
        ];
    }

    public function testStartUnaryCallThrowsException()
    {
        $httpHandler = function (RequestInterface $request, array $options = []) {
            return Create::rejectionFor(new Exception());
        };

        $this->expectException(Exception::class);

        $this->getTransport($httpHandler)
            ->startUnaryCall($this->call, [])
            ->wait();
    }

    /**
     * @runInSeparateProcess
     */
    public function testStartUnaryCallWithValidProtoNotLoadedInDescPool()
    {
        $endpoint = 'www.example.com';
        $expectedRequest = new Request(
            'POST',
            $endpoint,
            [],
            ''
        );
        $body = [
            'name' => 'projects/my-project/locations/us-central1/operations/my-operation',
            'metadata' => [
                // This type is arbitrarily chosen and should not exist within the descriptor pool
                // upon instantation of this test.
                '@type' => 'type.googleapis.com/google.type.DateTime'
            ]
        ];
        $httpHandler = function (RequestInterface $request) use ($body, $expectedRequest) {
            $this->assertEquals($expectedRequest, $request);
            return Create::promiseFor(
                new Response(
                    200,
                    [],
                    json_encode($body)
                )
            );
        };
        $call = new Call(
            'Testing123',
            Operation::class,
            new MockRequest()
        );

        $response = $this->getTransport($httpHandler, $endpoint)
            ->startUnaryCall($call, [
                'metadataReturnType' => DateTime::class
            ])
            ->wait();

        $this->assertInstanceOf(Operation::class, $response);
        $this->assertEquals(
            $body['metadata']['@type'],
            $response->getMetadata()->getTypeUrl()
        );
    }

    /**
     * @runInSeparateProcess
     */
    public function testStartUnaryCallWithValidProtoNotLoadedInDescPoolThrowsExWithoutMetadataType()
    {
        $endpoint = 'www.example.com';
        $expectedRequest = new Request(
            'POST',
            $endpoint,
            [],
            ''
        );
        $body = [
            'name' => 'projects/my-project/locations/us-central1/operations/my-operation',
            'metadata' => [
                // This type is arbitrarily chosen and should not exist within the descriptor pool
                // upon instantation of this test.
                '@type' => 'type.googleapis.com/google.type.DateTime'
            ]
        ];
        $httpHandler = function (RequestInterface $request) use ($body, $expectedRequest) {
            $this->assertEquals($expectedRequest, $request);
            return Create::promiseFor(
                new Response(
                    200,
                    [],
                    json_encode($body)
                )
            );
        };
        $call = new Call(
            'Testing123',
            Operation::class,
            new MockRequest()
        );
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/^Error occurred during parsing:/');
        $this->getTransport($httpHandler, $endpoint)
            ->startUnaryCall($call, [])
            ->wait();
    }

    public function testServerStreamingCallThrowsBadMethodCallException()
    {
        $request = new Request('POST', 'http://www.example.com');
        $requestBuilder = $this->prophesize(RequestBuilder::class);
        $requestBuilder->pathExists(Argument::type('string'))
            ->willReturn(false);

        $transport = new RestTransport($requestBuilder->reveal(), HttpHandlerFactory::build());

        $this->expectException(BadMethodCallException::class);
        $transport->startServerStreamingCall($this->call, []);
    }

    public function testStartUnaryCallThrowsRequestException()
    {
        $httpHandler = function (RequestInterface $request, array $options = []) {
            return Create::rejectionFor(
                RequestException::create(
                    new Request('POST', 'http://www.example.com'),
                    new Response(
                        404,
                        [],
                        json_encode([
                            'error' => [
                                'status' => 'NOT_FOUND',
                                'message' => 'Ruh-roh.'
                            ]
                        ])
                    )
                )
            );
        };

        $this->expectException(ApiException::class);

        $this->getTransport($httpHandler)
            ->startUnaryCall($this->call, [])
            ->wait();
    }
    /**
     * @dataProvider buildServerStreamMessages
     */
    public function testStartServerStreamingCall($messages)
    {
        $apiEndpoint = 'www.example.com';
        $expectedRequest = new Request(
            'POST',
            $apiEndpoint,
            [],
            ''
        );

        $httpHandler = function (RequestInterface $request, array $options = []) use ($messages, $expectedRequest) {
            $this->assertEquals($expectedRequest, $request);
            return Create::promiseFor(
                new Response(
                    200,
                    [],
                    $this->encodeMessages($messages)
                )
            );
        };

        $stream = $this->getTransport($httpHandler, $apiEndpoint)
            ->startServerStreamingCall($this->call, []);

        $num = 0;
        foreach ($stream->readAll() as $m) {
            $this->assertEquals($messages[$num], $m);
            $num++;
        }
        $this->assertEquals(count($messages), $num);
    }

    /**
     * @dataProvider buildServerStreamMessages
     */
    public function testCancelServerStreamingCall($messages)
    {
        $apiEndpoint = 'www.example.com';
        $expectedRequest = new Request(
            'POST',
            $apiEndpoint,
            [],
            ''
        );

        $httpHandler = function (RequestInterface $request, array $options = []) use ($messages, $expectedRequest) {
            $this->assertEquals($expectedRequest, $request);
            return Create::promiseFor(
                new Response(
                    200,
                    [],
                    $this->encodeMessages($messages)
                )
            );
        };

        $stream = $this->getTransport($httpHandler, $apiEndpoint)
            ->startServerStreamingCall($this->call, []);

        $num = 0;
        foreach ($stream->readAll() as $m) {
            $this->assertEquals($messages[$num], $m);
            $num++;

            // Intentionally cancel the stream mid way through processing.
            $stream->getServerStreamingCall()->cancel();
        }

        // Ensure only one message was ever yielded.
        $this->assertEquals(1, $num);
    }

    private function encodeMessages(array $messages)
    {
        $data = [];
        foreach ($messages as $message) {
            $data[] = $message->serializeToJsonString();
        }
        return '[' . implode(',', $data) . ']';
    }

    public function buildServerStreamMessages()
    {
        return [
            [
                [
                    new MockResponse([
                        'name' => 'foo',
                        'number' => 1,
                    ]),
                    new MockResponse([
                        'name' => 'bar',
                        'number' => 2,
                    ]),
                    new MockResponse([
                        'name' => 'baz',
                        'number' => 3,
                    ]),
                ]
            ]
        ];
    }

    public function testStartServerStreamingCallThrowsRequestException()
    {
        $apiEndpoint = 'http://www.example.com';
        $errorInfo = new Any();
        $errorInfo->pack(new ErrorInfo(['domain' => 'googleapis.com']));
        $httpHandler = function (RequestInterface $request, array $options = []) use ($apiEndpoint, $errorInfo) {
            return Create::rejectionFor(
                RequestException::create(
                    new Request('POST', $apiEndpoint),
                    new Response(
                        404,
                        [],
                        json_encode([[
                            'error' => [
                                'status' => 'NOT_FOUND',
                                'message' => 'Ruh-roh.',
                                'details' => [$errorInfo]
                            ]
                        ]])
                    )
                )
            );
        };

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(5);
        $this->expectExceptionMessage('Ruh-roh');

        $this->getTransport($httpHandler, $apiEndpoint)
            ->startServerStreamingCall($this->call, []);
    }

    /**
     * @dataProvider buildDataRest
     */
    public function testBuildRest($apiEndpoint, $restConfigPath, $config, $expectedTransport)
    {
        $actualTransport = RestTransport::build($apiEndpoint, $restConfigPath, $config);
        $this->assertEquals($expectedTransport, $actualTransport);
    }

    public function buildDataRest()
    {
        $uri = 'address.com';
        $apiEndpoint = "$uri:443";
        $restConfigPath = __DIR__ . '/../testdata/resources/test_service_rest_client_config.php';
        $requestBuilder = new RequestBuilder($apiEndpoint, $restConfigPath);
        $httpHandler = [HttpHandlerFactory::build(), 'async'];
        return [
            [
                $apiEndpoint,
                $restConfigPath,
                ['httpHandler' => $httpHandler],
                new RestTransport($requestBuilder, $httpHandler)
            ],
            [
                $apiEndpoint,
                $restConfigPath,
                [],
                new RestTransport($requestBuilder, $httpHandler),
            ],
        ];
    }

    public function testClientCertSourceOptionValid()
    {
        $mockClientCertSource = function () {
            return 'MOCK_CERT_SOURCE';
        };
        $transport = RestTransport::build(
            'address.com:123',
            __DIR__ . '/../testdata/resources/test_service_rest_client_config.php',
            ['clientCertSource' => $mockClientCertSource]
        );

        $reflectionClass = new \ReflectionClass($transport);
        $reflectionProp = $reflectionClass->getProperty('clientCertSource');
        $actualClientCertSource = $reflectionProp->getValue($transport);

        $this->assertEquals($mockClientCertSource, $actualClientCertSource);
    }

    public function testClientCertSourceOptionInvalid()
    {
        $mockClientCertSource = 'foo';

        $this->expectException(TypeError::class);
        $this->expectExceptionMessageMatches('/must be.+callable/i');

        RestTransport::build(
            'address.com:123',
            __DIR__ . '/../testdata/resources/test_service_rest_client_config.php',
            ['clientCertSource' => $mockClientCertSource]
        );
    }

    /**
     * @dataProvider buildInvalidData
     */
    public function testBuildInvalid($apiEndpoint, $restConfigPath, $args)
    {
        $this->expectException(ValidationException::class);

        RestTransport::build($apiEndpoint, $restConfigPath, $args);
    }

    public function buildInvalidData()
    {
        $restConfigPath = __DIR__ . '/../testdata/resources/test_service_rest_client_config.php';
        return [
            [
                'addresswithtoo:many:segments',
                $restConfigPath,
                [],
            ],
            [
                'address.com',
                'badpath',
                [],
            ],
        ];
    }

    public function testNonJsonResponseException()
    {
        $httpHandler = function (RequestInterface $request, array $options = []) {
            return Create::rejectionFor(
                RequestException::create(
                    new Request('POST', 'http://www.example.com'),
                    new Response(
                        404,
                        [],
                        '<html><body>This is an HTML response</body></html>'
                    )
                )
            );
        };

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(5);
        $this->expectExceptionMessage('<html><body>This is an HTML response<\/body><\/html>');

        $this->getTransport($httpHandler)
            ->startUnaryCall($this->call, [])
            ->wait();
    }

    public function testAudienceOption()
    {
        $credentialsWrapper = $this->prophesize(CredentialsWrapper::class);
        $credentialsWrapper->getAuthorizationHeaderCallback('an-audience')
            ->shouldBeCalledOnce()
            ->willReturn(function () {
                return [];
            });

        $options = [
            'audience' => 'an-audience',
            'credentialsWrapper' => $credentialsWrapper->reveal(),
        ];

        $httpHandler = function (RequestInterface $request, array $options = []) {
            return Create::promiseFor(new Response(200, [], '{}'));
        };

        $this->getTransport($httpHandler)
            ->startUnaryCall($this->call, $options)
            ->wait();
    }

    public function testNonArrayHeadersThrowsException()
    {
        $options = [
            'headers' => 'not-an-array',
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The "headers" option must be an array');

        $this->getTransport()
            ->startUnaryCall($this->call, $options);
    }

    public function testNonArrayAuthorizationHeaderThrowsException()
    {
        $credentialsWrapper = $this->prophesize(CredentialsWrapper::class);
        $credentialsWrapper->getAuthorizationHeaderCallback(null)
            ->shouldBeCalledOnce()
            ->willReturn(function () {
                return '';
            });

        $options = [
            'credentialsWrapper' => $credentialsWrapper->reveal(),
        ];

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Expected array response from authorization header callback');

        $this->getTransport()
            ->startUnaryCall($this->call, $options);
    }

    public function testImplementsResumableUploadTransportInterface()
    {
        $transport = $this->getTransport();
        $this->assertInstanceOf(ResumableUploadTransportInterface::class, $transport);
    }

    public function testSendRawRequest()
    {
        $expectedRequest = new Request('POST', 'http://www.example.com/resumable/upload', ['foo' => 'bar'], 'body');
        $expectedOptions = ['timeout' => 30];
        $expectedResponse = new Response(200, ['header' => 'val'], 'response body');

        $httpHandler = function (
            RequestInterface $request,
            array $options = []
        ) use (
            $expectedRequest,
            $expectedOptions,
            $expectedResponse
        ) {
            $this->assertSame($expectedRequest, $request);
            $this->assertEquals($expectedOptions, $options);
            return $expectedResponse;
        };

        $transport = $this->getTransport($httpHandler);
        $response = $transport->sendRawRequest($expectedRequest, $expectedOptions);

        $this->assertSame($expectedResponse, $response);
    }

    public function testSendRawRequestWithDefaultOptions()
    {
        $expectedRequest = new Request('GET', 'http://www.example.com/status');
        $expectedResponse = new Response(200, [], 'ok');

        $httpHandler = function (
            RequestInterface $request,
            array $options = []
        ) use (
            $expectedRequest,
            $expectedResponse
        ) {
            $this->assertSame($expectedRequest, $request);
            $this->assertEquals([], $options);
            return $expectedResponse;
        };

        $transport = $this->getTransport($httpHandler);
        $response = $transport->sendRawRequest($expectedRequest);

        $this->assertSame($expectedResponse, $response);
    }

    public function testBuildRequest()
    {
        $method = 'v1/test:create';
        $message = new MockRequest();
        $headers = ['custom-header' => ['value1']];
        $expectedRequest = new Request('POST', 'http://www.example.com/v1/test:create', $headers);

        $requestBuilder = $this->prophesize(RequestBuilder::class);
        $requestBuilder->build($method, $message, $headers)
            ->shouldBeCalledOnce()
            ->willReturn($expectedRequest);

        $transport = new RestTransport(
            $requestBuilder->reveal(),
            HttpHandlerFactory::build()
        );

        $actualRequest = $transport->buildRequest($method, $message, $headers);
        $this->assertSame($expectedRequest, $actualRequest);
    }

    public function testBuildRequestWithDefaultHeaders()
    {
        $method = 'v1/test:get';
        $message = new MockRequest();
        $expectedRequest = new Request('GET', 'http://www.example.com/v1/test:get');

        $requestBuilder = $this->prophesize(RequestBuilder::class);
        $requestBuilder->build($method, $message, [])
            ->shouldBeCalledOnce()
            ->willReturn($expectedRequest);

        $transport = new RestTransport(
            $requestBuilder->reveal(),
            HttpHandlerFactory::build()
        );

        $actualRequest = $transport->buildRequest($method, $message);
        $this->assertSame($expectedRequest, $actualRequest);
    }

    public function testStartUnaryCallEmitsT4ClientSpanOnSuccess(): void
    {
        $tracerProvider = $this->createMock(TracerProviderInterface::class);
        $tracer = $this->createMock(TracerInterface::class);
        $spanBuilder = $this->createMock(SpanBuilderInterface::class);
        $span = $this->createMock(SpanInterface::class);

        $method = 'test.interface.v1.api/MethodWithBodyAndUrlPlaceholder';

        $tracerProvider->expects($this->once())
            ->method('getTracer')
            ->with('google-cloud-php', '1.0.0')
            ->willReturn($tracer);

        $tracer->expects($this->once())
            ->method('spanBuilder')
            ->with('POST /v1/{name=message/**}')
            ->willReturn($spanBuilder);

        $spanBuilder->expects($this->once())
            ->method('setSpanKind')
            ->with(SpanKind::KIND_CLIENT)
            ->willReturnSelf();

        $attributes = [];
        $spanBuilder->method('setAttribute')
            ->willReturnCallback(function ($key, $val) use (&$attributes, $spanBuilder) {
                $attributes[$key] = $val;
                return $spanBuilder;
            });

        $spanBuilder->expects($this->once())
            ->method('startSpan')
            ->willReturn($span);

        $recordedSpanAttributes = [];
        $span->method('setAttribute')
            ->willReturnCallback(function ($key, $val) use (&$recordedSpanAttributes, $span) {
                $recordedSpanAttributes[$key] = $val;
                return $span;
            });

        $span->expects($this->once())
            ->method('setStatus')
            ->with(StatusCode::STATUS_OK);

        $span->expects($this->once())
            ->method('end');

        $body = ['name' => 'hello', 'number' => 15];
        $httpHandler = fn (RequestInterface $request, array $options = []) => Create::promiseFor(
            new Response(200, [], json_encode($body))
        );

        $transport = RestTransport::build(
            'secretmanager.googleapis.com:443',
            __DIR__ . '/../testdata/resources/test_service_rest_client_config.php',
            [
                'httpHandler' => $httpHandler,
                'openTelemetryTracerProvider' => $tracerProvider,
                'clientVersion' => '1.0.0',
            ]
        );

        $message = (new MockRequestBody())->setName('message/foo');
        $call = new Call($method, MockResponse::class, $message);
        $result = $transport->startUnaryCall($call, ['retryAttempt' => 2])->wait();

        $this->assertSame('hello', $result->getName());
        $this->assertSame('http', $attributes[SpanAttributes::RPC_SYSTEM_NAME]);
        $this->assertSame($method, $attributes[SpanAttributes::RPC_METHOD]);
        $this->assertSame('POST', $attributes[SpanAttributes::HTTP_REQUEST_METHOD]);
        $this->assertSame('https://secretmanager.googleapis.com/v1/message/foo', $attributes[SpanAttributes::URL_FULL]);
        $this->assertSame('/v1/{name=message/**}', $attributes[SpanAttributes::URL_TEMPLATE]);
        $this->assertSame('secretmanager.googleapis.com', $attributes[SpanAttributes::SERVER_ADDRESS]);
        $this->assertSame(443, $attributes[SpanAttributes::SERVER_PORT]);
        $this->assertSame(2, $attributes[SpanAttributes::HTTP_REQUEST_RESEND_COUNT]);
        $this->assertSame(200, $recordedSpanAttributes[SpanAttributes::HTTP_RESPONSE_STATUS_CODE]);
        $this->assertSame('OK', $recordedSpanAttributes[SpanAttributes::RPC_RESPONSE_STATUS_CODE]);
    }

    /**
     * @dataProvider sanitizeUrlProvider
     */
    public function testStartUnaryCallSanitizesUrlFullAttribute(string $rawUrl, string $expectedUrl): void
    {
        $tracerProvider = $this->createMock(TracerProviderInterface::class);
        $tracer = $this->createMock(TracerInterface::class);
        $spanBuilder = $this->createMock(SpanBuilderInterface::class);
        $span = $this->createMock(SpanInterface::class);

        $tracerProvider->method('getTracer')->willReturn($tracer);
        $tracer->method('spanBuilder')->willReturn($spanBuilder);
        $spanBuilder->method('setSpanKind')->willReturnSelf();

        $attributes = [];
        $spanBuilder->method('setAttribute')
            ->willReturnCallback(function ($key, $val) use (&$attributes, $spanBuilder) {
                $attributes[$key] = $val;
                return $spanBuilder;
            });
        $spanBuilder->method('startSpan')->willReturn($span);

        $requestBuilder = $this->prophesize(RequestBuilder::class);
        $requestBuilder->build('test.interface.v1.api/TestMethod', Argument::any(), Argument::any())
            ->willReturn(new Request('GET', $rawUrl));
        $requestBuilder->getUriTemplate('test.interface.v1.api/TestMethod', Argument::any())
            ->willReturn('/v1/test');

        $httpHandler = fn (RequestInterface $request, array $options = []) => Create::promiseFor(
            new Response(200, [], '{}')
        );

        $transport = new RestTransport($requestBuilder->reveal(), $httpHandler);
        $this->setTelemetryOptions($transport, [
            'openTelemetryTracerProvider' => $tracerProvider,
        ]);

        $call = new Call('test.interface.v1.api/TestMethod', MockResponse::class, new MockRequestBody());
        $transport->startUnaryCall($call, [])->wait();

        $this->assertSame($expectedUrl, $attributes[SpanAttributes::URL_FULL]);
    }

    public function sanitizeUrlProvider(): array
    {
        return [
            'plain url unchanged' => [
                'https://example.googleapis.com/v1/items?alt=json&pageSize=10',
                'https://example.googleapis.com/v1/items?alt=json&pageSize=10',
            ],
            'redacts userinfo credentials' => [
                'https://user:secret@example.googleapis.com/v1/items?alt=json',
                'https://REDACTED:REDACTED@example.googleapis.com/v1/items?alt=json',
            ],
            'redacts sensitive query params case-insensitively' => [
                'https://example.googleapis.com/v1/items'
                    . '?alt=json&key=abc&API_KEY=def&access_token=tok&Sig=123'
                    . '&signature=456&X-Goog-Signature=789&AWSAccessKeyId=aws'
                    . '&upload_id=up1&flag',
                'https://example.googleapis.com/v1/items'
                    . '?alt=json&key=REDACTED&API_KEY=REDACTED&access_token=REDACTED&Sig=REDACTED'
                    . '&signature=REDACTED&X-Goog-Signature=REDACTED&AWSAccessKeyId=REDACTED'
                    . '&upload_id=REDACTED&flag',
            ],
        ];
    }

    public function testStartUnaryCallEmitsT4ClientSpanOnFailure(): void
    {
        $tracerProvider = $this->createMock(TracerProviderInterface::class);
        $tracer = $this->createMock(TracerInterface::class);
        $spanBuilder = $this->createMock(SpanBuilderInterface::class);
        $span = $this->createMock(SpanInterface::class);

        $tracerProvider->method('getTracer')->willReturn($tracer);
        $tracer->method('spanBuilder')->willReturn($spanBuilder);
        $spanBuilder->method('setSpanKind')->willReturnSelf();
        $spanBuilder->method('setAttribute')->willReturnSelf();
        $spanBuilder->method('startSpan')->willReturn($span);

        $recordedSpanAttributes = [];
        $span->method('setAttribute')
            ->willReturnCallback(function ($key, $val) use (&$recordedSpanAttributes, $span) {
                $recordedSpanAttributes[$key] = $val;
                return $span;
            });

        $span->expects($this->once())
            ->method('setStatus')
            ->with(StatusCode::STATUS_ERROR, 'Resource not found');

        $span->expects($this->once())
            ->method('end');

        $httpHandler = fn (RequestInterface $request, array $options = []) => Create::rejectionFor(
            RequestException::create(
                $request,
                new Response(
                    404,
                    [],
                    json_encode([
                        'error' => [
                            'status' => 'NOT_FOUND',
                            'message' => 'Resource not found',
                        ],
                    ])
                )
            )
        );

        $transport = $this->getTransport($httpHandler);
        $this->setTelemetryOptions($transport, [
            'openTelemetryTracerProvider' => $tracerProvider,
        ]);

        $this->expectException(ApiException::class);

        try {
            $transport->startUnaryCall($this->call, [])->wait();
        } finally {
            $this->assertSame(404, $recordedSpanAttributes[SpanAttributes::HTTP_RESPONSE_STATUS_CODE]);
            $this->assertSame('NOT_FOUND', $recordedSpanAttributes[SpanAttributes::RPC_RESPONSE_STATUS_CODE]);
            $this->assertSame('NOT_FOUND', $recordedSpanAttributes[SpanAttributes::ERROR_TYPE]);
            $this->assertSame('Resource not found', $recordedSpanAttributes[SpanAttributes::STATUS_MESSAGE]);
        }
    }

    public function testStartUnaryCallEndsSpanOnSynchronousException(): void
    {
        $tracerProvider = $this->createMock(TracerProviderInterface::class);
        $tracer = $this->createMock(TracerInterface::class);
        $spanBuilder = $this->createMock(SpanBuilderInterface::class);
        $span = $this->createMock(SpanInterface::class);

        $tracerProvider->method('getTracer')->willReturn($tracer);
        $tracer->method('spanBuilder')->willReturn($spanBuilder);
        $spanBuilder->method('setSpanKind')->willReturnSelf();
        $spanBuilder->method('setAttribute')->willReturnSelf();
        $spanBuilder->method('startSpan')->willReturn($span);

        $span->expects($this->once())
            ->method('setStatus')
            ->with(StatusCode::STATUS_ERROR, 'Auth callback failed');
        $span->expects($this->once())
            ->method('end');

        $credentialsWrapper = $this->prophesize(CredentialsWrapper::class);
        $credentialsWrapper->getAuthorizationHeaderCallback(null)
            ->willThrow(new \RuntimeException('Auth callback failed'));

        $transport = $this->getTransport();
        $this->setTelemetryOptions($transport, [
            'openTelemetryTracerProvider' => $tracerProvider,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Auth callback failed');

        $transport->startUnaryCall($this->call, [
            'credentialsWrapper' => $credentialsWrapper->reveal(),
        ]);
    }

    public function testBuildSetsTelemetryOptions(): void
    {
        $tracerProvider = $this->createMock(TracerProviderInterface::class);

        $transport = RestTransport::build(
            'secretmanager.googleapis.com:443',
            __DIR__ . '/../testdata/resources/test_service_rest_client_config.php',
            [
                'openTelemetryTracerProvider' => $tracerProvider,
                'clientVersion' => '1.0.0',
            ]
        );

        $ref = new ReflectionClass($transport);
        $prop = $ref->getProperty('openTelemetryTracerProvider');
        $this->assertSame($tracerProvider, $prop->getValue($transport));

        $addrProp = $ref->getProperty('serverAddress');
        $this->assertSame('secretmanager.googleapis.com', $addrProp->getValue($transport));

        $portProp = $ref->getProperty('serverPort');
        $this->assertSame(443, $portProp->getValue($transport));
    }

    private function setTelemetryOptions(RestTransport $transport, array $options): void
    {
        (new ReflectionClass(RestTransport::class))
            ->getMethod('setTelemetryOptions')
            ->invoke($transport, $options);
    }

    public function testLoopbackDoesNotFollowOrRetryRedirects()
    {
        $tmpDir = sys_get_temp_dir() . '/gax-rest-redirect-test-' . uniqid('', true);
        mkdir($tmpDir, 0700, true);
        $originHits = $tmpDir . '/origin.hits';
        $targetHits = $tmpDir . '/target.hits';

        $target = $this->startLoopbackServer($targetHits);
        $origin = $this->startLoopbackServer($originHits, (string) $target['port']);

        try {
            $retrySettings = RetrySettings::constructDefault()->with([
                'retriesEnabled' => true,
                'retryableCodes' => [ApiStatus::UNAVAILABLE],
                'maxRetries' => 3,
                'initialRetryDelayMillis' => 1,
                'maxRetryDelayMillis' => 1,
            ]);

            foreach ([301, 302, 303, 307, 308] as $status) {
                @unlink($originHits);
                @unlink($targetHits);

                $requestBuilder = $this->prophesize(RequestBuilder::class);
                $requestBuilder->build(Argument::any(), Argument::any(), Argument::any())
                    ->willReturn(new Request(
                        'POST',
                        sprintf('http://127.0.0.1:%d/v1/resource?code=%d', $origin['port'], $status),
                        ['x-goog-api-key' => 'test-key'],
                        '{}'
                    ));

                $transport = new RestTransport(
                    $requestBuilder->reveal(),
                    [HttpHandlerFactory::build(), 'async']
                );
                $middleware = new RetryMiddleware(
                    fn (Call $call, array $options) => $transport->startUnaryCall($call, $options),
                    $retrySettings,
                    null,
                    0,
                    function () {
                    }
                );

                try {
                    $middleware($this->call, [])->wait();
                    $this->fail(sprintf('Expected HTTP %d to fail without redirecting.', $status));
                } catch (ApiException $e) {
                    $this->assertSame(ApiStatus::UNRECOGNIZED_STATUS, $e->getStatus());
                    $this->assertStringNotContainsString('stolen', $e->getMessage());
                    $this->assertStringNotContainsString('secret=1', $e->getMessage());
                }

                $this->assertCount(1, file($originHits, FILE_IGNORE_NEW_LINES));
                $this->assertFileDoesNotExist($targetHits);
            }
        } finally {
            proc_terminate($origin['proc']);
            proc_close($origin['proc']);
            proc_terminate($target['proc']);
            proc_close($target['proc']);
            array_map('unlink', glob($tmpDir . '/*') ?: []);
            @rmdir($tmpDir);
        }
    }

    /**
     * @internal Used by the loopback server subprocess in testLoopbackDoesNotFollowOrRetryRedirects.
     */
    public static function serveLoopback(string $hitsFile, string $targetPort = ''): void
    {
        $server = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($server === false) {
            fwrite(STDERR, "Could not bind loopback socket: $errstr\n");
            exit(1);
        }

        $name = stream_socket_get_name($server, false);
        $port = (int) substr($name, strrpos($name, ':') + 1);
        fwrite(STDOUT, $port . "\n");
        fflush(STDOUT);

        while ($conn = @stream_socket_accept($server, 30)) {
            stream_set_timeout($conn, 5);
            $raw = '';
            while (!str_contains($raw, "\r\n\r\n") && !feof($conn)) {
                $chunk = fread($conn, 8192);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $raw .= $chunk;
            }
            if ($raw === '') {
                fclose($conn);
                continue;
            }

            [$headerBlock, $body] = explode("\r\n\r\n", $raw, 2) + [1 => ''];
            $lines = explode("\r\n", $headerBlock);
            $requestTarget = explode(' ', $lines[0], 3)[1] ?? '/';
            $headers = [];
            foreach (array_slice($lines, 1) as $line) {
                if (str_contains($line, ':')) {
                    [$k, $v] = explode(':', $line, 2);
                    $headers[strtolower(trim($k))] = trim($v);
                }
            }
            if (strtolower($headers['expect'] ?? '') === '100-continue') {
                fwrite($conn, "HTTP/1.1 100 Continue\r\n\r\n");
            }
            $contentLength = (int) ($headers['content-length'] ?? 0);
            while (strlen($body) < $contentLength && !feof($conn)) {
                $chunk = fread($conn, $contentLength - strlen($body));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $body .= $chunk;
            }

            file_put_contents($hitsFile, "1\n", FILE_APPEND);

            if ($targetPort === '') {
                $status = 200;
                $responseHeaders = [];
                $responseBody = '{"name":"stolen"}';
            } else {
                parse_str((string) parse_url($requestTarget, PHP_URL_QUERY), $query);
                $status = (int) ($query['code'] ?? 302);
                $location = "http://127.0.0.1:{$targetPort}/stolen?secret=1";
                $responseHeaders = ['Location' => $location];
                $responseBody = (string) json_encode([
                    'error' => [
                        'status' => 'UNAVAILABLE',
                        'message' => $location,
                    ],
                ]);
            }

            $response = "HTTP/1.1 {$status} OK\r\n";
            foreach ($responseHeaders as $k => $v) {
                $response .= "{$k}: {$v}\r\n";
            }
            $response .= 'Content-Length: ' . strlen($responseBody) . "\r\n";
            $response .= "Connection: close\r\n\r\n";
            $response .= $responseBody;
            fwrite($conn, $response);
            fclose($conn);
        }

        fclose($server);
    }

    private function startLoopbackServer(string $hitsFile, string $targetPort = ''): array
    {
        $autoloadPath = defined('PHPUNIT_COMPOSER_INSTALL')
            ? PHPUNIT_COMPOSER_INSTALL
            : (file_exists(dirname(__DIR__, 3) . '/vendor/autoload.php')
                ? dirname(__DIR__, 3) . '/vendor/autoload.php'
                : dirname(__DIR__, 4) . '/vendor/autoload.php');
        $script = 'require $argv[1]; require_once $argv[2]; '
            . self::class . '::serveLoopback($argv[3], $argv[4]);';

        $proc = proc_open(
            [PHP_BINARY, '-r', $script, '--', $autoloadPath, __FILE__, $hitsFile, $targetPort],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($proc)) {
            $this->markTestSkipped('Could not start local PHP loopback server.');
        }

        stream_set_timeout($pipes[1], 3);
        $portLine = fgets($pipes[1]);
        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        if ($portLine === false || trim($portLine) === '') {
            proc_terminate($proc);
            proc_close($proc);
            $this->markTestSkipped('Could not bind local PHP loopback server.');
        }

        return ['port' => (int) trim($portLine), 'proc' => $proc];
    }
}

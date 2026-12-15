<?php
/*
 * Copyright 2020 Google Inc.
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

namespace Google\Auth\Tests\HttpHandler;

use Google\Auth\HttpHandler\Guzzle7HttpHandler;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Google\Auth\Logging\StdOutLogger;
use Google\Auth\Tests\BaseTest;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Promise\Promise;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @group http-handler
 */
class Guzzle7HttpHandlerTest extends BaseTest
{
    use ProphecyTrait;

    protected $client;
    protected $handler;

    public function setUp(): void
    {
        $this->client = $this->prophesize('GuzzleHttp\ClientInterface');
        $this->handler = new Guzzle7HttpHandler($this->client->reveal());
    }

    public function testSuccessfullySendsRequest()
    {
        $request = new Request('GET', 'https://domain.tld');
        $options = ['key' => 'value'];
        $response = new Response(200);

        $this->client->send($request, $options + ['allow_redirects' => false])->willReturn($response);

        $handler = $this->handler;

        $this->assertSame($response, $handler($request, $options));
    }

    public function testSuccessfullySendsRequestAsync()
    {
        $request = new Request('GET', 'https://domain.tld');
        $options = ['key' => 'value'];
        $response = new Response(200);
        $promise = new FulfilledPromise($response);

        $this->client->sendAsync($request, $options + ['allow_redirects' => false])->willReturn($promise);

        $handler = $this->handler;

        $this->assertSame($response, $handler->async($request, $options)->wait());
    }

    public function testLoggerGetsCalledIfLoggerIsPassed()
    {
        $requestPromise = new Promise(function () use (&$requestPromise) {
            $response = new Response(200);
            $requestPromise->resolve($response);
        });

        $mockLogger = $this->prophesize(StdOutLogger::class);
        $mockLogger->debug(Argument::cetera())
            ->shouldBeCalledTimes(2);

        $this->client->sendAsync(Argument::cetera())
            ->willReturn($requestPromise);

        $request = new Request('GET', 'https://domain.tld');
        $options = ['key' => 'value'];

        $handler = new Guzzle7HttpHandler($this->client->reveal(), $mockLogger->reveal());
        $handler->async($request, $options)->wait();
    }

    public function testLoggerDoesNotGetsCalledIfLoggerIsNotPassed()
    {
        $requestPromise = new Promise(function () use (&$requestPromise) {
            $response = new Response(200);
            $requestPromise->resolve($response);
        });

        $this->client->sendAsync(Argument::cetera())
            ->willReturn($requestPromise)
            ->shouldBeCalledTimes(1);

        $request = new Request('GET', 'https://domain.tld');
        $options = ['key' => 'value'];

        $handler = new Guzzle7HttpHandler($this->client->reveal());
        $handler->async($request, $options)->wait();

        $this->expectOutputString('');
    }

    /**
     * @dataProvider redirectStatusProvider
     */
    public function testRejectsUnexpectedRedirectResponses(int $status)
    {
        $location = 'https://target.example.test/secret?token=abc';
        $request = new Request('POST', 'https://origin.example.test/token');
        $response = new Response($status, ['Location' => $location]);

        $this->client->send($request, ['allow_redirects' => false])->willReturn($response);

        $handler = $this->handler;
        try {
            $handler($request);
            $this->fail('Expected BadResponseException for redirect response.');
        } catch (BadResponseException $e) {
            $this->assertSame($status, $e->getCode());
            $this->assertStringNotContainsString($location, $e->getMessage());
            $this->assertStringNotContainsString('token=abc', $e->getMessage());
        }
    }

    /**
     * @dataProvider redirectStatusProvider
     */
    public function testRejectsUnexpectedRedirectResponsesAsync(int $status)
    {
        $location = 'https://target.example.test/secret?token=abc';
        $request = new Request('GET', 'https://origin.example.test/resource');
        $response = new Response($status, ['Location' => $location]);

        $this->client->sendAsync($request, ['allow_redirects' => false])
            ->willReturn(new FulfilledPromise($response));

        try {
            $this->handler->async($request)->wait();
            $this->fail('Expected BadResponseException for async redirect response.');
        } catch (BadResponseException $e) {
            $this->assertSame($status, $e->getCode());
            $this->assertStringNotContainsString($location, $e->getMessage());
        }
    }

    public function testAllows304AndResumable308()
    {
        $notModifiedReq = new Request('GET', 'https://origin.example.test/object');
        $notModifiedResp = new Response(304);
        $this->client->send($notModifiedReq, ['allow_redirects' => false])->willReturn($notModifiedResp);

        $uploadReq = new Request('PUT', 'https://origin.example.test/upload', ['Content-Range' => 'bytes 0-1/4']);
        $uploadResp = new Response(308, ['Range' => 'bytes=0-1']);
        $this->client->send($uploadReq, ['allow_redirects' => false])->willReturn($uploadResp);

        $handler = $this->handler;
        $this->assertSame($notModifiedResp, $handler($notModifiedReq));
        $this->assertSame($uploadResp, $handler($uploadReq));
    }

    public function testRejects308OnNonPutRequestWithContentRange()
    {
        $request = new Request('POST', 'https://origin.example.test/upload', ['Content-Range' => 'bytes 0-1/4']);
        $response = new Response(308, ['Location' => 'https://target.example.test/steal']);
        $this->client->send($request, ['allow_redirects' => false])->willReturn($response);

        $handler = $this->handler;
        $this->expectException(BadResponseException::class);
        $this->expectExceptionCode(308);
        $handler($request);
    }

    /**
     * @dataProvider disabledAllowRedirectsProvider
     */
    public function testRejectsRedirectsWhenAllowRedirectsDisablesThem(array $allowRedirects)
    {
        $request = new Request('GET', 'https://origin.example.test/resource');
        $response = new Response(302, ['Location' => 'https://target.example.test/steal']);
        $options = ['allow_redirects' => $allowRedirects];

        $this->client->send($request, $options)->willReturn($response);
        $this->client->sendAsync($request, $options)->willReturn(new FulfilledPromise($response));

        $handler = $this->handler;
        try {
            $handler($request, $options);
            $this->fail('Expected BadResponseException for sync redirect response.');
        } catch (BadResponseException $e) {
            $this->assertSame(302, $e->getCode());
        }

        try {
            $handler->async($request, $options)->wait();
            $this->fail('Expected BadResponseException for async redirect response.');
        } catch (BadResponseException $e) {
            $this->assertSame(302, $e->getCode());
        }
    }

    public function disabledAllowRedirectsProvider(): array
    {
        return [
            'empty array' => [[]],
            'max zero' => [['max' => 0]],
        ];
    }

    public function testAllowsRedirectsWhenExplicitlyEnabled()
    {
        $request = new Request('GET', 'https://origin.example.test/resource');
        $response = new Response(302, ['Location' => 'https://target.example.test/next']);

        $this->client->send($request, ['allow_redirects' => true])->willReturn($response);
        $this->client->send($request, ['allow_redirects' => ['max' => 2]])->willReturn($response);

        $handler = $this->handler;
        $this->assertSame($response, $handler($request, ['allow_redirects' => true]));
        $this->assertSame($response, $handler($request, ['allow_redirects' => ['max' => 2]]));
    }

    public function testLoopbackDoesNotFollowRedirectsAcrossOrigins()
    {
        $tmpDir = sys_get_temp_dir() . '/auth-redirect-test-' . uniqid('', true);
        mkdir($tmpDir, 0700, true);
        $originHits = $tmpDir . '/origin.hits';
        $targetHits = $tmpDir . '/target.hits';
        $targetRouter = $tmpDir . '/target.php';
        $originRouter = $tmpDir . '/origin.php';

        file_put_contents(
            $targetRouter,
            sprintf(
                '<?php file_put_contents(%s, "1\n", FILE_APPEND); '
                . 'header("Content-Type: application/json"); echo "{\"ok\":true}";',
                var_export($targetHits, true)
            )
        );
        $target = $this->startLoopbackServer($targetRouter);

        file_put_contents(
            $originRouter,
            sprintf(
                '<?php file_put_contents(%s, "1\n", FILE_APPEND); '
                . '$code = (int) ($_GET["code"] ?? 302); http_response_code($code); '
                . 'header("Location: http://127.0.0.1:%d/stolen?secret=1");',
                var_export($originHits, true),
                $target['port']
            )
        );
        $origin = $this->startLoopbackServer($originRouter);

        try {
            $handlers = [
                HttpHandlerFactory::build(),
                HttpHandlerFactory::build(new Client()),
            ];
            foreach ($handlers as $handler) {
                foreach ([301, 302, 303, 307, 308] as $status) {
                    @unlink($originHits);
                    @unlink($targetHits);
                    $request = new Request(
                        'POST',
                        sprintf('http://127.0.0.1:%d/token?code=%d', $origin['port'], $status),
                        ['x-goog-api-key' => 'test-key'],
                        'grant_type=refresh_token&refresh_token=secret'
                    );
                    try {
                        $handler($request);
                        $this->fail(sprintf('Expected HTTP %d to fail without redirecting.', $status));
                    } catch (BadResponseException $e) {
                        $this->assertSame($status, $e->getCode());
                        $this->assertStringNotContainsString('stolen', $e->getMessage());
                        $this->assertStringNotContainsString('secret', $e->getMessage());
                    }
                    $this->assertCount(1, file($originHits, FILE_IGNORE_NEW_LINES));
                    $this->assertFileDoesNotExist($targetHits);
                }
            }
        } finally {
            $this->stopLoopbackServer($origin['proc']);
            $this->stopLoopbackServer($target['proc']);
            array_map('unlink', glob($tmpDir . '/*') ?: []);
            @rmdir($tmpDir);
        }
    }

    public function redirectStatusProvider(): array
    {
        return [[301], [302], [303], [307], [308]];
    }

    private function startLoopbackServer(string $router): array
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($socket === false) {
            $this->markTestSkipped("Could not bind loopback socket: $errstr");
        }
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        $port = (int) substr($name, strrpos($name, ':') + 1);

        $proc = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $port, $router],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($proc)) {
            $this->markTestSkipped('Could not start local PHP loopback server.');
        }
        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        $deadline = microtime(true) + 3.0;
        while (microtime(true) < $deadline) {
            $conn = @fsockopen('127.0.0.1', $port, $eNo, $eStr, 0.1);
            if ($conn !== false) {
                fclose($conn);
                return ['port' => $port, 'proc' => $proc];
            }
            usleep(25000);
        }

        $this->stopLoopbackServer($proc);
        $this->fail("Loopback server failed to listen on port $port.");
    }

    private function stopLoopbackServer($proc): void
    {
        proc_terminate($proc);
        proc_close($proc);
    }
}

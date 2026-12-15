<?php
/*
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     https://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
declare(strict_types=1);

namespace Google\Generator\Tests\Conformance;

use PHPUnit\Framework\TestCase;
use Google\ApiCore\ApiException;
use Google\ApiCore\KnownTypes;
use Google\ApiCore\InsecureCredentialsWrapper;
use Google\ApiCore\InsecureRequestBuilder;
use Google\ApiCore\RequestBuilder;
use Google\ApiCore\Transport\GrpcTransport;
use Google\ApiCore\Transport\TransportInterface;
use Google\ApiCore\Transport\RestTransport;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Google\Protobuf\Internal\Message;
use Google\Showcase\V1beta1\Client\EchoClient;
use Google\Showcase\V1beta1\EchoRequest;
use Google\Showcase\V1beta1\FailEchoWithDetailsRequest;
use Grpc\ChannelCredentials;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

final class ShowcaseTest extends TestCase
{
    private const TLS_GROUP = 'x-showcase-tls-group';
    private const TLS_CLIENT_SUPPORTED_GROUPS = 'x-showcase-tls-client-supported-groups';
    private const PEM_PATH = __DIR__ . '/showcase.pem';
    private const MLKEM1024_HOST = 'localhost:7470';
    private const MLKEM1024_PEM_PATH = __DIR__ . '/showcase-mlkem1024.pem';

    public function provideTransport()
    {
        return self::buildTransports('localhost:7469', self::PEM_PATH);
    }

    /** @dataProvider provideTransport **/
    public function testFailWithDetails(TransportInterface $transport): void
    {
        $echoClient = new EchoClient([
            'credentials' => new InsecureCredentialsWrapper(),
            'transport' => $transport,
        ]);
        try {
            $echoClient->failEchoWithDetails(new FailEchoWithDetailsRequest());

            // this should not be reached
            $this->fail('errors should have been thrown');
        } catch (ApiException $e) {
        }

        $this->assertGreaterThan(0, count($e->getErrorDetails()));
        foreach ($e->getErrorDetails() as $detail) {
            $this->assertInstanceOf(Message::class, $detail);
        }
    }

    /** @dataProvider provideTransport */
    public function testPqc(TransportInterface $transport): void
    {
        if (!file_exists(self::PEM_PATH)) {
            $this->markTestSkipped(
                'You need to run the showcase server with --tls ' .
                    '--ca-cert-output-file tests/Conformance/showcase.pem to run PQC tests'
            );
        }

        $expected = 'This is a test';
        $expectedGroup = 'X25519MLKEM768';
        $responseHeaders = null;
        $metadataCallback = function (array $metadata) use (&$responseHeaders) {
            $responseHeaders = $metadata;
        };

        $echoClient = new EchoClient([
            'credentials' => new InsecureCredentialsWrapper(),
            'transport' => $transport
        ]);

        $echoRequest = new EchoRequest();
        $echoRequest->setContent($expected);
        $response = $echoClient->echo($echoRequest, [
            'metadataCallback' => $metadataCallback
        ]);

        $this->assertEquals($expected, $response->getContent());
        $this->assertNotNull($responseHeaders);

        /** @var array<string, array<int, string>> $responseHeaders */
        $responseHeaders = array_change_key_case($responseHeaders, CASE_LOWER);
        $negotiatedGroup = $responseHeaders[self::TLS_GROUP][0];

        if ($transport instanceof GrpcTransport) {
            // gRPC must ALWAYS negotiate PQC
            $this->assertEquals($expectedGroup, $negotiatedGroup);
        } else {
            // REST uses host system OpenSSL (X25519MLKEM768 when PQC is available, or X25519 fallback)
            $this->assertContains($negotiatedGroup, [$expectedGroup, 'X25519']);
        }
    }

    public function provideMlKem1024Transport(): array
    {
        return self::buildTransports(self::MLKEM1024_HOST, self::MLKEM1024_PEM_PATH);
    }

    /**
     * Verifies that an unconfigured default client (both gRPC and HTTP/REST) fails the TLS 1.3
     * handshake when the server requires pure ML-KEM-1024 (0x0202).
     *
     * Note on gRPC opt-in: Native gRPC (PECL ext-grpc) currently has no positive ML-KEM-1024
     * opt-in test because ext-grpc (src/php/ext/grpc/channel_credentials.c) only binds legacy
     * grpc_ssl_credentials_create() rather than grpc_tls_credentials_options_set_key_exchange_groups
     * (GRPC_TLS_GROUP_MLKEM1024), and its statically bundled BoringSSL excludes MLKEM1024 from
     * defaults and ignores OPENSSL_CONF.
     *
     * @dataProvider provideMlKem1024Transport
     */
    public function testPqcMlKem1024DefaultClientRejected(TransportInterface $transport): void
    {
        $this->assertFileExists(
            self::MLKEM1024_PEM_PATH,
            'You need to run the showcase server with --port :7470 --tls --tls-groups 0x0202 ' .
                '--ca-cert-output-file Gax/tests/Conformance/showcase-mlkem1024.pem to run ML-KEM-1024 tests'
        );

        $echoClient = new EchoClient([
            'credentials' => new InsecureCredentialsWrapper(),
            'transport' => $transport,
        ]);

        $echoRequest = new EchoRequest();
        $echoRequest->setContent('This should fail TLS handshake');

        try {
            $echoClient->echo($echoRequest, ['retrySettings' => ['retriesEnabled' => false]]);
            $this->fail('Expected TLS handshake failure against ML-KEM-1024-only server');
        } catch (ApiException|GuzzleException $e) {
            $messages = [];
            for ($cur = $e; $cur !== null; $cur = $cur->getPrevious()) {
                $messages[] = $cur->getMessage();
            }
            $combinedMessage = implode(' | ', $messages);
            $this->assertMatchesRegularExpression(
                '/handshake/i',
                $combinedMessage,
                'Expected TLS handshake failure error, got: ' . $combinedMessage
            );
        }
    }

    public function testPqcMlKem1024RestOptInWithCurlCurves(): void
    {
        $this->assertFileExists(
            self::MLKEM1024_PEM_PATH,
            'You need to run the showcase server with --port :7470 --tls --tls-groups 0x0202 ' .
                '--ca-cert-output-file Gax/tests/Conformance/showcase-mlkem1024.pem to run ML-KEM-1024 tests'
        );
        $this->assertTrue(
            self::hasOpenSslMlKem1024Support(),
            'HTTP/REST ML-KEM-1024 opt-in requires OpenSSL >= 3.5.0'
        );

        $expected = 'ML-KEM-1024 curl opt-in test';
        $result = self::executeRestEcho(
            self::MLKEM1024_HOST,
            self::MLKEM1024_PEM_PATH,
            $expected,
            ['curl' => [\CURLOPT_SSL_EC_CURVES => 'MLKEM1024']]
        );

        $this->assertSame($expected, $result['content']);
        $this->assertSame('MLKEM1024', $result['group']);
        $this->assertContains('MLKEM1024', self::parseSupportedGroups($result['supportedGroups']));
    }

    public function testPqcMlKem1024RestOptInWithOpenSslConf(): void
    {
        $this->assertFileExists(
            self::MLKEM1024_PEM_PATH,
            'You need to run the showcase server with --port :7470 --tls --tls-groups 0x0202 ' .
                '--ca-cert-output-file Gax/tests/Conformance/showcase-mlkem1024.pem to run ML-KEM-1024 tests'
        );
        $this->assertTrue(
            self::hasOpenSslMlKem1024Support(),
            'HTTP/REST ML-KEM-1024 opt-in requires OpenSSL >= 3.5.0'
        );

        $opensslConfPath = tempnam(sys_get_temp_dir(), 'gax-openssl-mlkem1024-');
        $this->assertNotFalse($opensslConfPath, 'Failed to create temporary OpenSSL config file');

        $opensslConf = implode("\n", [
            'openssl_conf = openssl_init',
            '',
            '[openssl_init]',
            'ssl_conf = ssl_module',
            '',
            '[ssl_module]',
            'system_default = tls_system_default',
            '',
            '[tls_system_default]',
            'Groups = MLKEM1024',
            '',
        ]);
        file_put_contents($opensslConfPath, $opensslConf);

        $autoloadPath = file_exists(dirname(__DIR__, 2) . '/vendor/autoload.php')
            ? dirname(__DIR__, 2) . '/vendor/autoload.php'
            : dirname(__DIR__, 3) . '/vendor/autoload.php';
        $expected = 'ML-KEM-1024 OPENSSL_CONF opt-in test';
        $script = 'require $argv[1]; require_once $argv[2]; ' .
            'echo json_encode(' . self::class . '::executeRestEcho($argv[3], $argv[4], $argv[5]));';

        // OpenSSL reads OPENSSL_CONF once during libcrypto initialization, so spawn a fresh
        // PHP subprocess with OPENSSL_CONF set in its environment.
        $env = getenv();
        $env['OPENSSL_CONF'] = $opensslConfPath;

        try {
            $proc = proc_open(
                [
                    PHP_BINARY,
                    '-d',
                    'display_errors=stderr',
                    '-r',
                    $script,
                    '--',
                    $autoloadPath,
                    __FILE__,
                    self::MLKEM1024_HOST,
                    self::MLKEM1024_PEM_PATH,
                    $expected,
                ],
                [
                    1 => ['pipe', 'w'],
                    2 => ['pipe', 'w'],
                ],
                $pipes,
                null,
                $env
            );
            $this->assertIsResource($proc, 'Failed to launch PHP subprocess for OPENSSL_CONF test');

            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($proc);

            $this->assertSame(
                0,
                $exitCode,
                sprintf('OPENSSL_CONF subprocess failed (exit %d): %s', $exitCode, $stderr)
            );

            $result = json_decode((string) $stdout, true);
            $this->assertIsArray($result, 'Expected JSON output from subprocess, got: ' . $stdout);
            $this->assertSame($expected, $result['content'] ?? null);
            $this->assertSame('MLKEM1024', $result['group'] ?? null);

            $supportedGroups = self::parseSupportedGroups((string) ($result['supportedGroups'] ?? ''));
            $this->assertContains('MLKEM1024', $supportedGroups);
        } finally {
            @unlink($opensslConfPath);
        }
    }

    /**
     * @internal Used by testPqcMlKem1024RestOptInWithCurlCurves and the OPENSSL_CONF subprocess.
     *
     * @param array<string, mixed> $guzzleOptions
     * @return array{content: string, group: ?string, supportedGroups: string}
     */
    public static function executeRestEcho(
        string $host,
        string $pemPath,
        string $expected,
        array $guzzleOptions = []
    ): array {
        $restConfigPath = __DIR__ . '/src/V1beta1/resources/echo_rest_client_config.php';
        $requestBuilder = new RequestBuilder($host, $restConfigPath);
        $guzzleClient = new Client(array_merge(['verify' => $pemPath], $guzzleOptions));
        $httpHandler = HttpHandlerFactory::build($guzzleClient);
        $rest = new RestTransport($requestBuilder, [$httpHandler, 'async']);

        $responseHeaders = null;
        $echoClient = new EchoClient([
            'credentials' => new InsecureCredentialsWrapper(),
            'transport' => $rest,
        ]);
        $echoRequest = new EchoRequest();
        $echoRequest->setContent($expected);
        $response = $echoClient->echo($echoRequest, [
            'metadataCallback' => function (array $metadata) use (&$responseHeaders) {
                $responseHeaders = array_change_key_case($metadata, CASE_LOWER);
            },
        ]);

        return [
            'content' => $response->getContent(),
            'group' => $responseHeaders[self::TLS_GROUP][0] ?? null,
            'supportedGroups' => $responseHeaders[self::TLS_CLIENT_SUPPORTED_GROUPS][0] ?? '',
        ];
    }

    /**
     * @return array{grpc: array{0: GrpcTransport}, rest: array{0: RestTransport}}
     */
    private static function buildTransports(string $host, string $pemPath): array
    {
        $restConfigPath = __DIR__ . '/src/V1beta1/resources/echo_rest_client_config.php';

        if (file_exists($pemPath)) {
            $pemContents = file_get_contents($pemPath);
            $grpcCredentials = ChannelCredentials::createSsl($pemContents);
            $requestBuilder = new RequestBuilder($host, $restConfigPath);
            $guzzleClient = new Client(['verify' => $pemPath]);
        } else {
            $grpcCredentials = ChannelCredentials::createInsecure();
            $requestBuilder = new InsecureRequestBuilder($host, $restConfigPath);
            $guzzleClient = null;
        }

        $grpc = GrpcTransport::build(
            $host,
            [
                'stubOpts' => [
                    'credentials' => $grpcCredentials,
                ],
            ]
        );

        $httpHandler = HttpHandlerFactory::build($guzzleClient);
        $rest = new RestTransport($requestBuilder, [$httpHandler, 'async']);

        return [
            'grpc' => [$grpc],
            'rest' => [$rest],
        ];
    }

    private static function hasOpenSslMlKem1024Support(): bool
    {
        if (function_exists('curl_version')) {
            $curlInfo = curl_version();
            $sslVersion = is_array($curlInfo) ? (string) ($curlInfo['ssl_version'] ?? '') : '';
            if ($sslVersion !== '') {
                if (preg_match('/OpenSSL\/(\d+\.\d+\.\d+)/', $sslVersion, $matches) === 1) {
                    return version_compare($matches[1], '3.5.0', '>=');
                }

                return false;
            }
        }

        return defined('OPENSSL_VERSION_NUMBER') && OPENSSL_VERSION_NUMBER >= 0x30500000;
    }

    /**
     * @return array<int, string>
     */
    private static function parseSupportedGroups(string $header): array
    {
        if ($header === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode(',', $header)),
            static fn (string $group): bool => $group !== ''
        ));
    }
}

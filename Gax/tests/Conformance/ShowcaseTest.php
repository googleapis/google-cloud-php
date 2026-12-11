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

final class ShowcaseTest extends TestCase
{
    private const TLS_GROUP = 'x-showcase-tls-group';
    private const TLS_CLIENT_SUPPORTED_GROUPS = 'x-showcase-tls-client-supported-groups';
    private const PEM_PATH = __DIR__ . '/showcase.pem';
    private const MLKEM1024_HOST = 'localhost:7470';
    private const MLKEM1024_PEM_PATH = __DIR__ . '/showcase-mlkem1024.pem';

    public function provideTransport()
    {
        $host = 'localhost:7469';
        $restConfigPath = __DIR__ . '/src/V1beta1/resources/echo_rest_client_config.php';

        if (file_exists(self::PEM_PATH)) {
            $pemContents = file_get_contents(self::PEM_PATH);
            $grpcCredentials = ChannelCredentials::createSsl($pemContents);
            $requestBuilder = new RequestBuilder($host, $restConfigPath);
            $guzzleClient = new Client(['verify' => self::PEM_PATH]);
        } else {
            $grpcCredentials = ChannelCredentials::createInsecure();
            $requestBuilder = new InsecureRequestBuilder($host, $restConfigPath);
            $guzzleClient = null;
        }

        // build gRPC transport
        $grpc = GrpcTransport::build(
            $host,
            [
                'stubOpts' => [
                    'credentials' => $grpcCredentials
                ]
            ]
        );

        // build REST transport
        $httpHandler = HttpHandlerFactory::build($guzzleClient);
        $rest = new RestTransport($requestBuilder, [$httpHandler, 'async']);

        return [[$grpc], [$rest]];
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
        $restConfigPath = __DIR__ . '/src/V1beta1/resources/echo_rest_client_config.php';

        if (file_exists(self::MLKEM1024_PEM_PATH)) {
            $pemContents = file_get_contents(self::MLKEM1024_PEM_PATH);
            $grpcCredentials = ChannelCredentials::createSsl($pemContents);
            $requestBuilder = new RequestBuilder(self::MLKEM1024_HOST, $restConfigPath);
            $guzzleClient = new Client(['verify' => self::MLKEM1024_PEM_PATH]);
        } else {
            $grpcCredentials = ChannelCredentials::createInsecure();
            $requestBuilder = new InsecureRequestBuilder(self::MLKEM1024_HOST, $restConfigPath);
            $guzzleClient = null;
        }

        $grpc = GrpcTransport::build(
            self::MLKEM1024_HOST,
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
        if (!file_exists(self::MLKEM1024_PEM_PATH)) {
            $this->markTestSkipped(
                'You need to run the showcase server with --port :7470 --tls --tls-groups 0x0202 ' .
                    '--ca-cert-output-file Gax/tests/Conformance/showcase-mlkem1024.pem to run ML-KEM-1024 tests'
            );
        }

        $echoClient = new EchoClient([
            'credentials' => new InsecureCredentialsWrapper(),
            'transport' => $transport,
        ]);

        $echoRequest = new EchoRequest();
        $echoRequest->setContent('This should fail TLS handshake');

        try {
            $echoClient->echo($echoRequest, ['retrySettings' => ['retriesEnabled' => false]]);
            $this->fail('Expected TLS handshake failure against ML-KEM-1024-only server');
        } catch (\Throwable $e) {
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
        if (!file_exists(self::MLKEM1024_PEM_PATH)) {
            $this->markTestSkipped(
                'You need to run the showcase server with --port :7470 --tls --tls-groups 0x0202 ' .
                    '--ca-cert-output-file Gax/tests/Conformance/showcase-mlkem1024.pem to run ML-KEM-1024 tests'
            );
        }

        if (!self::hasOpenSslMlKem1024Support()) {
            $this->markTestSkipped('HTTP/REST ML-KEM-1024 opt-in requires OpenSSL >= 3.5.0');
        }

        if (!defined('CURLOPT_SSL_EC_CURVES')) {
            $this->markTestSkipped('CURLOPT_SSL_EC_CURVES requires PHP >= 8.2 with ext-curl');
        }

        $restConfigPath = __DIR__ . '/src/V1beta1/resources/echo_rest_client_config.php';
        $requestBuilder = new RequestBuilder(self::MLKEM1024_HOST, $restConfigPath);
        $guzzleClient = new Client([
            'verify' => self::MLKEM1024_PEM_PATH,
            'curl' => [\CURLOPT_SSL_EC_CURVES => 'MLKEM1024'],
        ]);
        $httpHandler = HttpHandlerFactory::build($guzzleClient);
        $rest = new RestTransport($requestBuilder, [$httpHandler, 'async']);

        $expected = 'ML-KEM-1024 curl opt-in test';
        $responseHeaders = null;
        $metadataCallback = function (array $metadata) use (&$responseHeaders) {
            $responseHeaders = $metadata;
        };

        $echoClient = new EchoClient([
            'credentials' => new InsecureCredentialsWrapper(),
            'transport' => $rest,
        ]);

        $echoRequest = new EchoRequest();
        $echoRequest->setContent($expected);
        $response = $echoClient->echo($echoRequest, [
            'metadataCallback' => $metadataCallback,
        ]);

        $this->assertEquals($expected, $response->getContent());
        $this->assertNotNull($responseHeaders);

        /** @var array<string, array<int, string>> $responseHeaders */
        $responseHeaders = array_change_key_case($responseHeaders, CASE_LOWER);
        $this->assertEquals('MLKEM1024', $responseHeaders[self::TLS_GROUP][0] ?? null);

        $supportedGroups = self::parseSupportedGroups(
            $responseHeaders[self::TLS_CLIENT_SUPPORTED_GROUPS][0] ?? ''
        );
        $this->assertContains('MLKEM1024', $supportedGroups);
    }

    public function testPqcMlKem1024RestOptInWithOpenSslConf(): void
    {
        if (!file_exists(self::MLKEM1024_PEM_PATH)) {
            $this->markTestSkipped(
                'You need to run the showcase server with --port :7470 --tls --tls-groups 0x0202 ' .
                    '--ca-cert-output-file Gax/tests/Conformance/showcase-mlkem1024.pem to run ML-KEM-1024 tests'
            );
        }

        if (!self::hasOpenSslMlKem1024Support()) {
            $this->markTestSkipped('HTTP/REST ML-KEM-1024 opt-in requires OpenSSL >= 3.5.0');
        }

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

        $autoloadPath = dirname(__DIR__, 2) . '/vendor/autoload.php';
        $restConfigPath = __DIR__ . '/src/V1beta1/resources/echo_rest_client_config.php';
        $expected = 'ML-KEM-1024 OPENSSL_CONF opt-in test';

        $script = <<<'PHP'
require $argv[1];
$host = $argv[2];
$pemPath = $argv[3];
$restConfigPath = $argv[4];
$expected = $argv[5];

$requestBuilder = new Google\ApiCore\RequestBuilder($host, $restConfigPath);
$guzzleClient = new GuzzleHttp\Client(['verify' => $pemPath]);
$httpHandler = Google\Auth\HttpHandler\HttpHandlerFactory::build($guzzleClient);
$rest = new Google\ApiCore\Transport\RestTransport($requestBuilder, [$httpHandler, 'async']);

$responseHeaders = null;
$echoClient = new Google\Showcase\V1beta1\Client\EchoClient([
    'credentials' => new Google\ApiCore\InsecureCredentialsWrapper(),
    'transport' => $rest,
]);
$echoRequest = new Google\Showcase\V1beta1\EchoRequest();
$echoRequest->setContent($expected);
$response = $echoClient->echo($echoRequest, [
    'metadataCallback' => function (array $metadata) use (&$responseHeaders) {
        $responseHeaders = array_change_key_case($metadata, CASE_LOWER);
    },
]);

echo json_encode([
    'content' => $response->getContent(),
    'group' => $responseHeaders['x-showcase-tls-group'][0] ?? null,
    'supportedGroups' => $responseHeaders['x-showcase-tls-client-supported-groups'][0] ?? '',
]);
PHP;

        // OpenSSL reads OPENSSL_CONF once during libcrypto initialization, so spawn a fresh
        // PHP subprocess with OPENSSL_CONF set in its environment.
        $env = getenv();
        $env['OPENSSL_CONF'] = $opensslConfPath;

        try {
            $proc = proc_open(
                [
                    PHP_BINARY,
                    '-r',
                    $script,
                    '--',
                    $autoloadPath,
                    self::MLKEM1024_HOST,
                    self::MLKEM1024_PEM_PATH,
                    $restConfigPath,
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

    private static function hasOpenSslMlKem1024Support(): bool
    {
        if (function_exists('curl_version')) {
            $curlInfo = curl_version();
            $sslVersion = is_array($curlInfo) ? (string) ($curlInfo['ssl_version'] ?? '') : '';
            if (preg_match('/OpenSSL\/(\d+\.\d+\.\d+)/', $sslVersion, $matches) === 1) {
                return version_compare($matches[1], '3.5.0', '>=');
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

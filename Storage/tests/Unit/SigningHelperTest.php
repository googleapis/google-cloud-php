<?php
/**
 * Copyright 2019 Google LLC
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

namespace Google\Cloud\Storage\Tests\Unit;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\GetUniverseDomainInterface;
use Google\Auth\SignBlobInterface;
use Google\Cloud\Core\Exception\GoogleException;
use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\Core\RequestWrapper;
use Google\Cloud\Core\Testing\TestHelpers;
use Google\Cloud\Core\Timestamp;
use Google\Cloud\Storage\Connection\Rest;
use Google\Cloud\Storage\SigningHelper;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @group storage
 * @group storage-signing-helper
 * @group storage-signed-url
 */
class SigningHelperTest extends TestCase
{
    use ProphecyTrait;

    const CLIENT_EMAIL = 'test@test.iam.gserviceaccount.com';
    const BUCKET = 'test-bucket';
    const OBJECT = 'test-object';
    const GENERATION = 11111;

    private $helper;

    public function setUp(): void
    {
        $this->helper = TestHelpers::stub(SigningHelperStub::class);
    }

    public function testDefaultUrlSigningVersionIsV4()
    {
        $this->assertSame('v4', SigningHelper::DEFAULT_URL_SIGNING_VERSION);
    }

    /**
     * @dataProvider signVersions
     */
    public function testSignVersions(array $options, string $expectedVersion)
    {
        $credentials = $this->createCredentialsMock();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $expires = (int) $now->format('U') + 60;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn($return);

        $url = $this->helper->sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            $options + ['timestamp' => $now]
        );

        $parts = parse_url($url);
        parse_str($parts['query'], $query);

        if ($expectedVersion === 'v4') {
            $expectedCredential = sprintf(
                '%s/%s/auto/storage/goog4_request',
                self::CLIENT_EMAIL,
                $now->format(SigningHelper::V4_DATESTAMP_FORMAT)
            );
            $this->assertSame(SigningHelper::V4_ALGO_NAME, $query['X-Goog-Algorithm'] ?? null);
            $this->assertSame($expectedCredential, $query['X-Goog-Credential'] ?? null);
            $this->assertSame($now->format(SigningHelper::V4_TIMESTAMP_FORMAT), $query['X-Goog-Date'] ?? null);
            $this->assertSame('60', $query['X-Goog-Expires'] ?? null);
            $this->assertArrayHasKey('X-Goog-SignedHeaders', $query);
            $this->assertSame(bin2hex(base64_decode($return)), $query['X-Goog-Signature'] ?? null);
            $this->assertArrayNotHasKey('GoogleAccessId', $query);
            $this->assertArrayNotHasKey('Expires', $query);
            $this->assertArrayNotHasKey('Signature', $query);
        } else {
            $this->assertSame(self::CLIENT_EMAIL, $query['GoogleAccessId'] ?? null);
            $this->assertSame((string) $expires, $query['Expires'] ?? null);
            $this->assertSame($return, $query['Signature'] ?? null);
            $this->assertArrayNotHasKey('X-Goog-Algorithm', $query);
            $this->assertArrayNotHasKey('X-Goog-Signature', $query);
        }
    }

    public function signVersions()
    {
        return [
            'omitted version defaults to v4' => [[], 'v4'],
            'null version defaults to v4' => [['version' => null], 'v4'],
            'explicit v4' => [['version' => 'v4'], 'v4'],
            'explicit uppercase V4' => [['version' => 'V4'], 'v4'],
            'explicit v2' => [['version' => 'v2'], 'v2'],
            'explicit uppercase V2' => [['version' => 'V2'], 'v2'],
        ];
    }

    public function testSignDefaultEnforcesV4MaxExpiration()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'V4 Signed URLs may not have an expiration greater than seven days in the future.'
        );

        $this->helper->sign(
            $this->mockConnection($this->createCredentialsMock()->reveal()),
            (new \DateTimeImmutable())->modify('+20 days'),
            $this->createResource(),
            self::GENERATION,
            []
        );
    }

    public function testSignExplicitV2AllowsExpirationOverSevenDays()
    {
        $credentials = $this->createCredentialsMock();
        $expires = (new \DateTimeImmutable())->modify('+20 days');
        $return = base64_encode('SIGNATURE');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn($return);

        $url = $this->helper->sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $this->createResource(),
            self::GENERATION,
            ['version' => 'v2']
        );

        $parts = parse_url($url);
        parse_str($parts['query'], $query);

        $this->assertSame(self::CLIENT_EMAIL, $query['GoogleAccessId']);
        $this->assertSame($expires->format('U'), $query['Expires']);
        $this->assertSame($return, $query['Signature']);
        $this->assertArrayNotHasKey('X-Goog-Algorithm', $query);
        $this->assertArrayNotHasKey('X-Goog-Signature', $query);
    }

    public function testSignInvalidVersionThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid signing version.');

        $this->helper->sign(
            $this->mockConnection($this->createCredentialsMock()->reveal()),
            time() + 60,
            $this->createResource(),
            self::GENERATION,
            ['version' => 'v3']
        );
    }

    /**
     * @dataProvider signBucketBoundHostnameSchemes
     */
    public function testSignBucketBoundHostnameSchemeDefault(
        array $options,
        string $expectedScheme,
        string $expectedParam
    ) {
        $credentials = $this->createCredentialsMock();
        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn(base64_encode('SIGNATURE'));

        $url = $this->helper->sign(
            $this->mockConnection($credentials->reveal()),
            time() + 60,
            $this->createResource(),
            self::GENERATION,
            ['bucketBoundHostname' => 'cdn.example.com'] + $options
        );

        $parts = parse_url($url);
        parse_str($parts['query'], $query);

        $this->assertSame($expectedScheme, $parts['scheme']);
        $this->assertSame('cdn.example.com', $parts['host']);
        $this->assertArrayHasKey($expectedParam, $query);
    }

    public function signBucketBoundHostnameSchemes()
    {
        return [
            'default v4 preserves http scheme' => [[], 'http', 'X-Goog-Algorithm'],
            'explicit v2 uses https scheme' => [['version' => 'v2'], 'https', 'GoogleAccessId'],
        ];
    }

    public function testV2Sign()
    {
        $credentials = $this->createCredentialsMock();
        $expires = time() + 2;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn($return);

        $url = $this->helper->v2Sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            []
        );

        $parts = parse_url($url);
        parse_str($parts['query'], $query);

        $this->assertEquals('https', $parts['scheme']);
        $this->assertEquals(SigningHelper::DEFAULT_DOWNLOAD_HOST, $parts['host']);
        $this->assertEquals($resource, $parts['path']);

        $this->assertEquals(self::CLIENT_EMAIL, $query['GoogleAccessId']);
        $this->assertEquals($expires, $query['Expires']);
        $this->assertEquals(urlencode($return), $query['Signature']);
        $this->assertEquals(self::GENERATION, $query['generation']);
    }

    /**
     * @dataProvider v2Params
     */
    public function testV2SignParams($key, $value, $paramKey, $paramValue = null)
    {
        $credentials = $this->createCredentialsMock();
        $expires = time() + 2;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn($return);

        $url = $this->helper->v2Sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            [
                $key => $value
            ]
        );

        $parts = parse_url($url);
        parse_str($parts['query'], $query);
        $this->assertEquals($paramValue ?: $value, $query[$paramKey]);
    }

    public function v2Params()
    {
        return [
            ['responseType', 'text/plain', 'response-content-type', 'text/plain'],
            ['responseDisposition', 'dispo', 'response-content-disposition'],
            ['saveAsName', 'test.txt', 'response-content-disposition', 'attachment; filename="test.txt"']
        ];
    }

    public function testV2CanonicalRequestAndBucketBoundHostname()
    {
        $credentials = $this->createCredentialsMock();
        $expires = time() + 2;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $contentMd5 = 'md5-value';
        $contentType = 'text/plain';
        $headers = [
            'x-goog-foo' => 'bar',
            'x-goog-bar' => 'foo'
        ];

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn($return);

        $this->helper->createV2CanonicalRequest = function ($request) use (
            $contentMd5,
            $contentType,
            $expires,
            $headers,
            $resource
        ) {
            $this->assertEquals('GET', $request[0]);
            $this->assertEquals($contentMd5, $request[1]);
            $this->assertEquals($contentType, $request[2]);
            $this->assertEquals($expires, $request[3]);

            // re-ordered to alpha
            $this->assertEquals('x-goog-bar:foo', $request[4]);
            $this->assertEquals('x-goog-foo:bar', $request[5]);

            $this->assertEquals($resource, $request[6]);

            return '';
        };

        $url = $this->helper->v2Sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            [
                'headers' => $headers,
                'bucketBoundHostname' => 'example.com',
                'contentMd5' => $contentMd5,
                'contentType' => $contentType
            ]
        );

        $parts = parse_url($url);
        $this->assertEquals('example.com', $parts['host']);
    }

    public function testV4Sign()
    {
        $credentials = $this->createCredentialsMock();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $expires = $now->format('U') + 2;
        $expectedExpires = 2;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $requestTimestamp = $now->format('Ymd\THis\Z');
        $requestDatestamp = $now->format('Ymd');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn($return);

        $url = $this->helper->v4Sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            [
                'timestamp' => $now
            ]
        );

        $parts = parse_url($url);

        $this->assertEquals('https', $parts['scheme']);
        $this->assertEquals(SigningHelper::DEFAULT_DOWNLOAD_HOST, $parts['host']);
        $this->assertEquals($resource, $parts['path']);

        parse_str($parts['query'], $query);

        $this->assertEquals(bin2hex(base64_decode($return)), $query['X-Goog-Signature']);
        $this->assertEquals($requestTimestamp, $query['X-Goog-Date']);
        $this->assertEquals($expectedExpires, $query['X-Goog-Expires']);
        $this->assertEquals(self::GENERATION, $query['generation']);
        $this->assertArrayHasKey('X-Goog-SignedHeaders', $query);
    }

    public function testV4SignCanonicalRequestAndBucketBoundHostname()
    {
        $credentials = $this->createCredentialsMock();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $expires = $now->format('U') + 2;
        $resource = $this->createResource();
        $contentType = 'text/plain';
        $contentMd5 = 'md5-string';
        $responseType = 'text/pdf';
        $responseDisposition = 'dispo';
        $bucketBoundHostname = 'foo.bar.com';

        $requestTimestamp = $now->format('Ymd\THis\Z');
        $requestDatestamp = $now->format('Ymd');
        $credentialScope = sprintf('%s/auto/storage/goog4_request', $requestDatestamp);
        $credential = sprintf('%s/%s', self::CLIENT_EMAIL, $credentialScope);

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn('');

        $this->helper->createV4CanonicalRequest = function ($request) use (
            $resource,
            $contentType,
            $contentMd5,
            $responseType,
            $responseDisposition,
            $bucketBoundHostname,
            $credential,
            $requestTimestamp
        ) {
            $expectedHeaders = 'content-md5;content-type;host';

            $this->assertEquals('GET', $request[0]);
            $this->assertEquals($resource, $request[1]);

            parse_str($request[2], $query);
            $this->assertEquals(self::GENERATION, $query['generation']);
            $this->assertEquals($responseDisposition, $query['response-content-disposition']);
            $this->assertEquals($responseType, $query['response-content-type']);
            $this->assertEquals(SigningHelper::V4_ALGO_NAME, $query['X-Goog-Algorithm']);
            $this->assertEquals($credential, $query['X-Goog-Credential']);
            $this->assertEquals($requestTimestamp, $query['X-Goog-Date']);
            $this->assertEquals($expectedHeaders, $query['X-Goog-SignedHeaders']);

            $headers = explode("\n", $request[3]);
            $this->assertStringContainsString('content-md5:' . $contentMd5, $headers);
            $this->assertStringContainsString('content-type:' . $contentType, $headers);
            $this->assertStringContainsString('host:' . $bucketBoundHostname, $headers);

            $this->assertEquals($expectedHeaders, $request[4]);
            $this->assertEquals('UNSIGNED-PAYLOAD', $request[5]);
        };

        $url = $this->helper->v4Sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            [
                'contentType' => $contentType,
                'contentMd5' => $contentMd5,
                'responseType' => $responseType,
                'responseDisposition' => $responseDisposition,
                'bucketBoundHostname' => $bucketBoundHostname,
                'timestamp' => $now
            ]
        );

        $parts = parse_url($url);
        $this->assertEquals($bucketBoundHostname, $parts['host']);
        $this->assertEquals('/' . self::OBJECT, $parts['path']);
    }

    /**
     * @dataProvider hostnames
     */
    public function testV4BucketBoundHostnameFix($bucketBoundHostname, $expected = null, $expectedScheme = 'http')
    {
        $credentials = $this->createCredentialsMock();
        $expires = time() + 2;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn($return);

        $url = $this->helper->v4Sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            [
                'bucketBoundHostname' => $bucketBoundHostname
            ]
        );

        $parts = parse_url($url);
        $this->assertEquals($expectedScheme, $parts['scheme']);
        $this->assertEquals($expected ?: $bucketBoundHostname, $parts['host']);
    }

    /**
     * @dataProvider hostnames
     */
    public function testV2BucketBoundHostnameFix($bucketBoundHostname, $expected = null)
    {
        $credentials = $this->createCredentialsMock();
        $expires = time() + 2;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn($return);

        $url = $this->helper->v2Sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            [
                'bucketBoundHostname' => $bucketBoundHostname
            ]
        );

        $parts = parse_url($url);
        $this->assertEquals($expected ?: $bucketBoundHostname, $parts['host']);
    }

    /**
     * @dataProvider hostnames
     */
    public function testCnameStillWorks($bucketBoundHostname, $expected = null)
    {
        $credentials = $this->createCredentialsMock();
        $expires = time() + 2;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn($return);

        $url = $this->helper->v4Sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            [
                'cname' => $bucketBoundHostname
            ]
        );

        $parts = parse_url($url);
        $this->assertEquals($expected ?: $bucketBoundHostname, $parts['host']);
    }

    public function hostnames()
    {
        return [
            ['example.com', null, 'http'],
            ['foo.example.com', null, 'http'],
            ['https://example.com', 'example.com', 'https'],
            ['http://example.com', 'example.com', 'http'],
            ['//example.com', 'example.com', 'http']
        ];
    }

    public function testV4SignCanonicalRequestSaveAsName()
    {
        $credentials = $this->createCredentialsMock();
        $expires = time() + 2;
        $resource = $this->createResource();
        $saveAsName = 'test.txt';

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn('');

        $this->helper->createV4CanonicalRequest = function ($request) use ($saveAsName) {
            parse_str($request[2], $query);
            $expectedDisposition = 'attachment; filename="' . $saveAsName . '"';
            $this->assertEquals($expectedDisposition, $query['response-content-disposition']);
        };

        $this->helper->v4Sign(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $resource,
            self::GENERATION,
            [
                'saveAsName' => $saveAsName
            ]
        );
    }

    public function testV4SignInvalidExpiration()
    {
        $this->expectException(\InvalidArgumentException::class);

        $expires = (new \DateTime)->modify('+20 days');
        $this->helper->v4Sign(
            $this->mockConnection($this->createCredentialsMock()->reveal()),
            $expires,
            '',
            null,
            []
        );
    }

    public function testV4PostPolicyJsonEncoding()
    {
        $value = 'prefix\u0041suffix';
        $credentials = $this->createCredentialsMock();
        $now = new \DateTimeImmutable('2020-01-23T04:35:30Z', new \DateTimeZone('UTC'));
        $expires = (int) $now->format('U') + 10;

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn(base64_encode('SIGNATURE'));

        $res = $this->helper->v4PostPolicy(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $this->createResource(self::BUCKET, $value),
            [
                'timestamp' => $now,
                'fields' => ['x-goog-meta-example' => $value],
            ]
        );

        $policy = json_decode(base64_decode($res['fields']['policy']), true);
        $this->assertIsArray($policy);
        $this->assertContains(['key' => $value], $policy['conditions']);
        $this->assertContains(['x-goog-meta-example' => $value], $policy['conditions']);
    }

    public function testV4PostPolicyInvalidEncodingThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('json_encode error:');

        $credentials = $this->createCredentialsMock();
        $credentials->signBlob(Argument::cetera())
            ->shouldNotBeCalled();

        $now = new \DateTimeImmutable('2020-01-23T04:35:30Z', new \DateTimeZone('UTC'));
        $expires = (int) $now->format('U') + 10;

        $this->helper->v4PostPolicy(
            $this->mockConnection($credentials->reveal()),
            $expires,
            $this->createResource(self::BUCKET, "example-object-\x80"),
            ['timestamp' => $now]
        );
    }

    /**
     * @dataProvider expirations
     */
    public function testExpirations($expiration, $expected)
    {
        $credentials = $this->createCredentialsMock();
        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalled()
            ->willReturn('');

        $this->helper->createV2CanonicalRequest = function ($request) use ($expected) {
            $this->assertEquals($expected, $request[3]);
            return '';
        };

        $this->helper->v2Sign(
            $this->mockConnection($credentials->reveal()),
            $expiration,
            $this->createResource(),
            self::GENERATION,
            []
        );
    }

    public function expirations()
    {
        $tenMins = (new \DateTimeImmutable)->modify('+10 minutes');

        return [
            [
                new Timestamp($tenMins),
                $tenMins->format('U')
            ], [
                $tenMins,
                $tenMins->format('U')
            ], [
                time() + 10,
                time() + 10
            ]
        ];
    }

    /**
     * @dataProvider urlMethods
     */
    public function testInvalidExpiration($method)
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->helper->$method(
            $this->mockConnection($this->createCredentialsMock()->reveal()),
            'foobar',
            $this->createResource(),
            self::GENERATION,
            []
        );
    }

    public function urlMethods()
    {
        return [
            ['v2Sign'],
            ['v4Sign']
        ];
    }

    /**
     * @dataProvider options
     */
    public function testNormalizeOptions(array $options, ?array $expected = null, $exception = null)
    {
        if ($exception) {
            $this->expectException($exception);
        }

        $res = $this->helper->proxyPrivateMethodCall('normalizeOptions', [
            $options,
            SigningHelper::DEFAULT_DOWNLOAD_HOST,
        ]);

        if (!$exception) {
            $expectedKeys = array_keys($expected ?: $options);
            $fromRes = [];
            foreach ($expectedKeys as $key) {
                if (isset($res[$key])) {
                    $fromRes[$key] = $res[$key];
                }
            }

            $this->assertEquals($expected ?: $options, $fromRes);
        }
    }

    public function options()
    {
        return [
            [
                ['method' => 'GET']
            ], [
                ['method' => 'POST'], null, \InvalidArgumentException::class
            ], [
                ['method' => 'POST', 'allowPost' => true], ['method' => 'POST']
            ], [
                ['method' => 'PUT']
            ], [
                ['method' => 'DELETE']
            ], [
                ['method' => 'Foo'], null, \InvalidArgumentException::class
            ], [
                ['method' => 'POST'], null, \InvalidArgumentException::class
            ], [
                ['bucketBoundHostname' => 'example.com'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'http']
            ], [
                ['bucketBoundHostname' => 'https://example.com'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'https']
            ], [
                ['bucketBoundHostname' => 'http://example.com'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'http']
            ], [
                ['bucketBoundHostname' => '//example.com'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'http']
            ], [
                ['cname' => 'https://example.com'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'https']
            ], [
                ['cname' => 'http://example.com'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'http']
            ], [
                ['bucketBoundHostname' => 'example.com', 'scheme' => null],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'http']
            ], [
                ['bucketBoundHostname' => 'https://example.com', 'scheme' => null],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'https']
            ], [
                ['bucketBoundHostname' => 'https://example.com', 'scheme' => 'http'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'http']
            ], [
                ['bucketBoundHostname' => 'http://example.com', 'scheme' => 'https'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'https']
            ], [
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'HTTPS'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'https']
            ], [
                ['bucketBoundHostname' => 'example.com', 'scheme' => ''],
                null,
                \InvalidArgumentException::class
            ], [
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'ftp'],
                null,
                \InvalidArgumentException::class
            ], [
                ['bucketBoundHostname' => 'example.com', 'scheme' => 123],
                null,
                \InvalidArgumentException::class
            ], [
                ['bucketBoundHostname' => 'example.com', 'scheme' => true],
                null,
                \InvalidArgumentException::class
            ], [
                ['bucketBoundHostname' => 'example.com', 'scheme' => ['http']],
                null,
                \InvalidArgumentException::class
            ], [
                ['bucketBoundHostname' => 'HTTPS://example.com'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'https']
            ], [
                ['bucketBoundHostname' => 'HTTP://example.com'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'http']
            ], [
                ['bucketBoundHostname' => 'ftp://example.com'],
                ['bucketBoundHostname' => 'example.com', 'scheme' => 'http']
            ]
        ];
    }

    /**
     * @dataProvider invalidTimestamps
     */
    public function testNormalizeOptionsInvalidTimestamps($timestamp)
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->helper->proxyPrivateMethodCall('normalizeOptions', [
            ['timestamp' => $timestamp],
            SigningHelper::DEFAULT_DOWNLOAD_HOST,
        ]);
    }

    public function invalidTimestamps()
    {
        return [
            [(object) ['a' => 'b']],
            [['a' => 'b']],
            [123],
            ['hello world'],
            [date('Y-m-d')]
        ];
    }

    /**
     * @dataProvider headers
     */
    public function testNormalizeHeaders(array $input, array $expected)
    {
        $res = $this->helper->proxyPrivateMethodCall('normalizeHeaders', [$input]);

        $this->assertEquals($expected, $res);
    }

    public function headers()
    {
        return [
            [
                [
                    'x-goog-foo' => ['a', 'b'],
                    'x-goog-bar' => 'a',
                    'X-goog-blah' => 'hi'
                ], [
                    'x-goog-foo' => 'a, b',
                    'x-goog-bar' => 'a',
                    'x-goog-blah' => 'hi'
                ]
            ], [
                [
                    'x-goog-foo' => 'test' . PHP_EOL . 'test',
                    'x-goog-bar' => ['test' . PHP_EOL . 'test', 'test' . PHP_EOL . 'test']
                ], [
                    'x-goog-foo' => 'testtest',
                    'x-goog-bar' => 'testtest, testtest'
                ]
            ]
        ];
    }

    /**
     * @dataProvider v2InvalidHeaders
     */
    public function testV2InvalidHeaders($header)
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->helper->v2Sign(
            $this->mockConnection($this->prophesize(SignBlobInterface::class)->reveal()),
            time() + 10,
            '/foo/bar',
            null,
            [
                'headers' => [
                    $header => 'val'
                ]
            ]
        );
    }

    public function v2InvalidHeaders()
    {
        return [
            ['x-goog-encryption-key'],
            ['x-goog-encryption-key-sha256']
        ];
    }

    /**
     * @dataProvider resources
     */
    public function testNormalizeUriPath($resource, $bucketBoundHostname, $expected)
    {
        $res = $this->helper->proxyPrivateMethodCall('normalizeUriPath', [
            $bucketBoundHostname,
            $resource,
            SigningHelper::DEFAULT_DOWNLOAD_HOST,
        ]);

        $this->assertEquals($expected, $res);
    }

    public function resources()
    {
        return [
            [
                '/bucket/object.txt',
                SigningHelper::DEFAULT_DOWNLOAD_HOST,
                '/bucket/object.txt'
            ], [
                '/bucket/folder/object.txt',
                SigningHelper::DEFAULT_DOWNLOAD_HOST,
                '/bucket/folder/object.txt'
            ], [
                '/bucket/object.txt',
                'example.com',
                '/object.txt'
            ], [
                '/bucket/folder/object.txt',
                'example.com',
                '/folder/object.txt'
            ], [
                '/bucket',
                SigningHelper::DEFAULT_DOWNLOAD_HOST,
                '/bucket'
            ], [
                '/bucket',
                'example.com',
                ''
            ],
        ];
    }

    /**
     * @dataProvider urlMethods
     */
    public function testVirtualHostedStyle($method)
    {
        $bucket = 'foo';
        $object = 'bar.gif';
        $resource = sprintf('%s/%s', $bucket, $object);

        $url = $this->helper->$method(
            $this->mockConnection($this->prophesize(SignBlobInterface::class)->reveal()),
            time() + 10,
            $resource,
            null,
            [
                'virtualHostedStyle' => true
            ]
        );

        $parts = parse_url($url);
        $this->assertEquals(
            sprintf('%s.storage.googleapis.com', $bucket),
            $parts['host']
        );
        $this->assertEquals('/bar.gif', $parts['path']);
    }

    /**
     * @dataProvider keyfiles
     */
    public function testGetSigningCredentialsWithKeyfile($input, $keyfile, $name)
    {
        $scopes = ['foo'];

        $rw = $this->prophesize(RequestWrapper::class);
        $rw->scopes()->shouldBeCalled()->willReturn($scopes);
        $conn = $this->mockConnection($this->createCredentialsMock(), $rw);

        $res = $this->helper->proxyPrivateMethodCall('getSigningCredentials', [
            $conn,
            [
                $name => $input
            ]
        ]);

        $this->assertInstanceOf(ServiceAccountCredentials::class, $res[0]);
        $this->assertEquals($keyfile['client_email'], $res[0]->getClientName());
    }

    /**
     * @dataProvider keyfiles
     */
    public function testGetSigningCredentialsWithKeyfileCustomScopes($input, $keyfile, $name)
    {
        $scopes = ['foo'];
        $conn = $this->mockConnection($this->createCredentialsMock());

        $res = $this->helper->proxyPrivateMethodCall('getSigningCredentials', [
            $conn,
            [
                $name => $input,
                'scopes' => $scopes
            ]
        ]);

        $auth = TestHelpers::getPrivateProperty($res[0], 'auth');
        $this->assertEquals($scopes[0], $auth->getScope());
    }

    public function keyfiles()
    {
        $keyfilePath = __DIR__ . '/data/signed-url-v4-service-account.json';
        $keyfile = json_decode(file_get_contents($keyfilePath), true);
        return [
            [$keyfilePath, $keyfile, 'keyFilePath'],
            [$keyfile, $keyfile, 'keyFile']
        ];
    }

    public function testGetSigningCredentialsInvalidKeyfilePath()
    {
        $this->expectException(\InvalidArgumentException::class);

        $conn = $this->mockConnection();

        $res = $this->helper->proxyPrivateMethodCall('getSigningCredentials', [
            $conn,
            [
                'keyFilePath' => '/wow/i/hope/this/path/never/exists.json'
            ]
        ]);
    }

    private function createCredentialsMock(
        string $universeDomain = GetUniverseDomainInterface::DEFAULT_UNIVERSE_DOMAIN
    ) {
        $credentials = $this->prophesize(ServiceAccountCredentials::class);
        $credentials->getClientName()->willReturn(self::CLIENT_EMAIL);
        $credentials->getUniverseDomain()->willReturn($universeDomain);

        return $credentials;
    }

    private function createResource($bucket = null, $object = null)
    {
        return sprintf('/%s/%s', $bucket ?: self::BUCKET, $object ?: self::OBJECT);
    }

    private function mockConnection(
        $credentials = null,
        $rw = null,
        string $universeDomain = GetUniverseDomainInterface::DEFAULT_UNIVERSE_DOMAIN
    ) {
        $rw = $rw ?: $this->prophesize(RequestWrapper::class);

        if ($credentials) {
            $rw->getCredentialsFetcher()->willReturn($credentials);
        } else {
            $rw->getCredentialsFetcher()->shouldNotBeCalled();
        }
        $rw->universeDomain()->willReturn($universeDomain);
        $rw->checkUniverseDomain(Argument::any());

        $conn = $this->prophesize(Rest::class);
        $conn->requestWrapper()->willReturn($rw->reveal());

        return $conn->reveal();
    }

    public function testRetrySignBlobSuccessFirstAttempt()
    {
        $signBlobFn = function () {
            return 'signature';
        };

        $res = $this->helper->proxyPrivateMethodCall('retrySignBlob', [
            $signBlobFn
        ]);

        $this->assertEquals('signature', $res);
    }

    public function testRetrySignBlobSuccessAfterRetries()
    {
        $attempt = 0;
        $signBlobFn = function () use (&$attempt) {
            if (++$attempt < 3) {
                throw new ServiceException('Transient error', 503);
            }
            return 'signature';
        };

        $res = $this->helper->proxyPrivateMethodCall('retrySignBlob', [
            $signBlobFn
        ]);

        $this->assertEquals('signature', $res);
        $this->assertEquals(3, $attempt);
    }

    public function testRetrySignBlobNonRetryableError()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage('Non-retryable error');

        $signBlobFn = function () {
            throw new ServiceException('Non-retryable error', 400);
        };

        $res = $this->helper->proxyPrivateMethodCall('retrySignBlob', [
            $signBlobFn
        ]);
    }

    public function testRetrySignBlobThrowsExceptionAfterThreeAttempts()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage('Transient error (5 attempts)');

        $attempt = 0;
        $signBlobFn = function () use (&$attempt) {
            throw new ServiceException(
                sprintf('Transient error (%s attempts)', ++$attempt),
                503
            );
        };

        $this->helper->proxyPrivateMethodCall('retrySignBlob', [$signBlobFn]);
    }

    public function testV2SignUsesConnectionUniverseDomain()
    {
        $credentials = $this->createCredentialsMock('example.com');
        $expires = time() + 60;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalledTimes(2)
            ->willReturn($return);

        $conn = $this->mockConnection($credentials->reveal(), null, 'example.com');

        $url = $this->helper->v2Sign($conn, $expires, $resource, self::GENERATION, []);
        $parts = parse_url($url);
        $this->assertSame('https', $parts['scheme']);
        $this->assertSame('storage.example.com', $parts['host']);
        $this->assertSame($resource, $parts['path']);

        $vhUrl = $this->helper->v2Sign(
            $conn,
            $expires,
            $resource,
            self::GENERATION,
            ['virtualHostedStyle' => true]
        );
        $vhParts = parse_url($vhUrl);
        $this->assertSame('https', $vhParts['scheme']);
        $this->assertSame(self::BUCKET . '.storage.example.com', $vhParts['host']);
        $this->assertSame('/' . self::OBJECT, $vhParts['path']);
    }

    public function testV4SignUsesConnectionUniverseDomain()
    {
        $credentials = $this->createCredentialsMock('example.com');
        $timestamp = new \DateTimeImmutable('2026-01-01T00:00:00Z', new \DateTimeZone('UTC'));
        $expires = (int) $timestamp->format('U') + 60;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $signedStrings = [];
        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalledTimes(2)
            ->will(function ($args) use (&$signedStrings, $return) {
                $signedStrings[] = $args[0];
                return $return;
            });

        $conn = $this->mockConnection($credentials->reveal(), null, 'example.com');

        $url = $this->helper->v4Sign($conn, $expires, $resource, self::GENERATION, [
            'timestamp' => $timestamp,
        ]);
        $parts = parse_url($url);
        $this->assertSame('https', $parts['scheme']);
        $this->assertSame('storage.example.com', $parts['host']);
        $this->assertSame($resource, $parts['path']);

        $vhUrl = $this->helper->v4Sign(
            $conn,
            $expires,
            $resource,
            self::GENERATION,
            [
                'timestamp' => $timestamp,
                'virtualHostedStyle' => true,
            ]
        );
        $vhParts = parse_url($vhUrl);
        $this->assertSame('https', $vhParts['scheme']);
        $this->assertSame(self::BUCKET . '.storage.example.com', $vhParts['host']);
        $this->assertSame('/' . self::OBJECT, $vhParts['path']);

        // Path-style and virtual-hosted signatures must differ (host + canonical resource).
        $this->assertCount(2, $signedStrings);
        $this->assertNotSame($signedStrings[0], $signedStrings[1]);

        $pathCanonical = implode("\n", [
            'GET',
            $resource,
            substr($parts['query'], 0, strpos($parts['query'], '&X-Goog-Signature=')),
            "host:storage.example.com\n",
            'host',
            'UNSIGNED-PAYLOAD',
        ]);
        $this->assertStringEndsWith(hash('sha256', $pathCanonical), $signedStrings[0]);

        $vhCanonical = implode("\n", [
            'GET',
            '/' . self::OBJECT,
            substr($vhParts['query'], 0, strpos($vhParts['query'], '&X-Goog-Signature=')),
            'host:' . self::BUCKET . ".storage.example.com\n",
            'host',
            'UNSIGNED-PAYLOAD',
        ]);
        $this->assertStringEndsWith(hash('sha256', $vhCanonical), $signedStrings[1]);
    }

    public function testV4PostPolicyUsesConnectionUniverseDomain()
    {
        $credentials = $this->createCredentialsMock('example.com');
        $expires = time() + 60;
        $resource = $this->createResource();
        $return = base64_encode('SIGNATURE');

        $credentials->signBlob(Argument::type('string'), Argument::type('array'))
            ->shouldBeCalledTimes(3)
            ->willReturn($return);

        $conn = $this->mockConnection($credentials->reveal(), null, 'example.com');

        $policy = $this->helper->v4PostPolicy($conn, $expires, $resource);
        $this->assertSame('https://storage.example.com/' . self::BUCKET . '/', $policy['url']);

        $vhPolicy = $this->helper->v4PostPolicy($conn, $expires, $resource, [
            'virtualHostedStyle' => true,
        ]);
        $this->assertSame('https://' . self::BUCKET . '.storage.example.com/', $vhPolicy['url']);

        $cnamePolicy = $this->helper->v4PostPolicy($conn, $expires, $resource, [
            'cname' => 'cdn.example.com',
        ]);
        $this->assertSame('http://cdn.example.com/', $cnamePolicy['url']);
    }

    public function testGetSigningCredentialsRejectsUniverseDomainMismatch()
    {
        $this->expectException(GoogleException::class);
        $this->expectExceptionMessage(
            'The configured universe domain (example.com) does not match '
            . 'the credential universe domain (googleapis.com)'
        );

        $credentials = $this->createCredentialsMock(GetUniverseDomainInterface::DEFAULT_UNIVERSE_DOMAIN);
        $conn = $this->prophesize(Rest::class);
        $conn->requestWrapper()->willReturn(new RequestWrapper(['universeDomain' => 'example.com']));

        $this->helper->proxyPrivateMethodCall('getSigningCredentials', [
            $conn->reveal(),
            [
                'credentialsFetcher' => $credentials->reveal(),
            ]
        ]);
    }

    public function testGetSigningCredentialsThrowsWhenRequestWrapperIsNull()
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Connection does not have a RequestWrapper.');

        $conn = $this->prophesize(Rest::class);
        $conn->requestWrapper()->willReturn(null);

        $this->helper->proxyPrivateMethodCall('getSigningCredentials', [
            $conn->reveal(),
            []
        ]);
    }
}

//@codingStandardsIgnoreStart
class SigningHelperStub extends SigningHelper
{
    public $createV4CanonicalRequest;

    public $createV2CanonicalRequest;

    private function createV4CanonicalRequest(array $request)
    {
        $callPrivate = $this->callPrivate('createV4CanonicalRequest', [$request]);
        return $this->createV4CanonicalRequest
            ? call_user_func($this->createV4CanonicalRequest, $request)
            : \Closure::bind($callPrivate, null, new SigningHelper);
    }

    private function createV2CanonicalRequest(array $request)
    {
        $callPrivate = $this->callPrivate('createV2CanonicalRequest', [$request]);
        return $this->createV2CanonicalRequest
            ? call_user_func($this->createV2CanonicalRequest, $request)
            : \Closure::bind($callPrivate, null, new SigningHelper);
    }

    public function proxyPrivateMethodCall($method, array $args)
    {
        $parent = new SigningHelper;
        $cb = function () use ($method) {
            return call_user_func_array([$this, $method], func_get_args()[0]);
        };

        $callPrivate = $cb->bindTo($parent, SigningHelper::class);
        return $callPrivate($args);
    }

    private function callPrivate($method, array $args)
    {
        return function (SigningHelper $helper) use ($method, $args) {
            return $helper->$method($args);
        };
    }
}

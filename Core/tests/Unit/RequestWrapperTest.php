<?php

/**
 * Copyright 2015 Google Inc.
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

namespace Google\Cloud\Core\Tests\Unit;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\FetchAuthTokenCache;
use Google\Auth\FetchAuthTokenInterface;
use Google\Auth\GetQuotaProjectInterface;
use Google\Auth\GetUniverseDomainInterface;
use Google\Auth\UpdateMetadataInterface;
use Google\Cloud\Core\AnonymousCredentials;
use Google\Cloud\Core\Exception\BadRequestException;
use Google\Cloud\Core\Exception\ConflictException;
use Google\Cloud\Core\Exception\GoogleException;
use Google\Cloud\Core\Exception\NotFoundException;
use Google\Cloud\Core\Exception\ServerException;
use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\Core\RequestWrapper;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use ReflectionClass;

/**
 * @group core
 */
class RequestWrapperTest extends TestCase
{
    use ProphecyTrait;

    const VERSION = 'v0.1';

    private static $requestOptions = [
        'restOptions' => ['debug' => true],
        'requestTimeout' => 3.5
    ];

    public function testSuccessfullySendsRequest()
    {
        $expectedBody = 'responseBody';
        $response = new Response(200, [], $expectedBody);

        $requestWrapper = new RequestWrapper([
            'accessToken' => 'abc',
            'httpHandler' => function ($request, $options = []) use ($response) {
                $this->assertEquals(self::$requestOptions['restOptions']['debug'], $options['debug']);
                $this->assertEquals(self::$requestOptions['requestTimeout'], $options['timeout']);
                return $response;
            }
        ]);

        $actualResponse = $requestWrapper->send(
            new Request('GET', 'http://www.example.com'),
            self::$requestOptions
        );

        $this->assertEquals($expectedBody, (string) $actualResponse->getBody());
    }

    public function testSuccessfullySendsAsyncRequest()
    {
        $expectedBody = 'responseBody';
        $response = new Response(200, [], $expectedBody);

        $requestWrapper = new RequestWrapper([
            'accessToken' => 'abc',
            'asyncHttpHandler' => function ($request, $options = []) use ($response) {
                $this->assertEquals(self::$requestOptions['restOptions']['debug'], $options['debug']);
                $this->assertEquals(self::$requestOptions['requestTimeout'], $options['timeout']);
                return Create::promiseFor($response);
            }
        ]);

        $actualPromise = $requestWrapper->sendAsync(
            new Request('GET', 'http://www.example.com'),
            self::$requestOptions
        );

        $this->assertInstanceOf(PromiseInterface::class, $actualPromise);
        $this->assertEquals(
            $expectedBody,
            (string) $actualPromise
                ->wait()
                ->getBody()
        );
    }

    public function testClientLevelRestOptionsSurvivePerCallRestOptions()
    {
        $actualOptions = [];
        $requestWrapper = new RequestWrapper([
            'accessToken' => 'abc',
            'restOptions' => ['proxy' => 'http://proxy.example.com:8080', 'verify' => false],
            'httpHandler' => function ($request, $options = []) use (&$actualOptions) {
                $actualOptions = $options;
                return new Response(200);
            }
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com'),
            ['restOptions' => ['headers' => ['X-Goog-Hash' => 'crc32c=abc']]]
        );

        $this->assertEquals('http://proxy.example.com:8080', $actualOptions['proxy']);
        $this->assertFalse($actualOptions['verify']);
        $this->assertEquals(['X-Goog-Hash' => 'crc32c=abc'], $actualOptions['headers']);
    }

    public function testPerCallRestOptionsTakePrecedenceOverClientLevelOnes()
    {
        $actualOptions = [];
        $requestWrapper = new RequestWrapper([
            'accessToken' => 'abc',
            'restOptions' => ['proxy' => 'http://proxy.example.com:8080', 'debug' => false],
            'httpHandler' => function ($request, $options = []) use (&$actualOptions) {
                $actualOptions = $options;
                return new Response(200);
            }
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com'),
            ['restOptions' => ['debug' => true]]
        );

        $this->assertTrue($actualOptions['debug']);
        $this->assertEquals('http://proxy.example.com:8080', $actualOptions['proxy']);
    }

    public function testRestOptionHeadersAreMergedRatherThanReplaced()
    {
        $actualOptions = [];
        $requestWrapper = new RequestWrapper([
            'accessToken' => 'abc',
            'restOptions' => ['headers' => ['X-Client' => 'default', 'X-Keep' => 'yes']],
            'httpHandler' => function ($request, $options = []) use (&$actualOptions) {
                $actualOptions = $options;
                return new Response(200);
            }
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com'),
            ['restOptions' => ['headers' => ['X-Client' => 'per-call', 'X-Goog-Hash' => 'crc32c=abc']]]
        );

        $this->assertEquals([
            'X-Client' => 'per-call',
            'X-Goog-Hash' => 'crc32c=abc',
            'X-Keep' => 'yes',
        ], $actualOptions['headers']);
    }

    public function testSendAsyncRetriesOnFailure()
    {
        $actualDelays = 0;
        $expectedRetries = 5;
        $requestWrapper = new RequestWrapper([
            'retries' => $expectedRetries,
            'accessToken' => 'abc',
            'restRetryFunction' => function () {
                return true; // always retry
            },
            'restDelayFunction' => function ($delay) use (&$actualDelays) {
                // instead of actually delaying, just mark that we attempted
                // a retry
                $actualDelays++;
            },
            'asyncHttpHandler' => function ($request, $options = []) {
                return Create::rejectionFor(new \Exception());
            }
        ]);

        $promise = $requestWrapper->sendAsync(new Request('GET', 'http://www.example.com'))
            ->then(null, function (\Exception $ex) {
                $this->assertInstanceOf(ServiceException::class, $ex);
            })->wait();

        $this->assertEquals($expectedRetries, $actualDelays);
    }

    public function testGetKeyfile()
    {
        $kf = 'hello world';

        $requestWrapper = new RequestWrapper([
            'keyFile' => $kf
        ]);

        $this->assertEquals($kf, $requestWrapper->keyFile());
    }

    public function testThrowsExceptionWhenRequestFails()
    {
        $this->expectException(GoogleException::class);

        $requestWrapper = new RequestWrapper([
            'accessToken' => 'abc',
            'httpHandler' => function ($request, $options = []) {
                throw new \Exception();
            }
        ]);

        $requestWrapper->send(new Request('GET', 'http://wwww.example.com'));
    }

    public function testThrowsExceptionWithInvalidCredentialsFetcher()
    {
        $this->expectException(InvalidArgumentException::class);

        $credentialsFetcher = new \stdClass();

        $requestWrapper = new RequestWrapper([
            'credentialsFetcher' => $credentialsFetcher
        ]);
    }

    public function testThrowsExceptionWithInvalidCache()
    {
        $this->expectException(InvalidArgumentException::class);

        $cache = new \stdClass();

        $requestWrapper = new RequestWrapper([
            'authCache' => $cache
        ]);
    }

    /**
     * @dataProvider credentialsProvider
     */
    public function testCredentialsFetcher($wrapperConfig)
    {
        $requestWrapper = new RequestWrapper($wrapperConfig);

        $this->assertInstanceOf(
            FetchAuthTokenInterface::class,
            $requestWrapper->getCredentialsFetcher()
        );
    }

    /**
     * @dataProvider keyFileCredentialsProvider
     */
    public function testCredentialsFromKeyFileStreamCanBeReadMultipleTimes($wrapperConfig)
    {
        $requestWrapper = new RequestWrapper($wrapperConfig);

        $requestWrapper->getCredentialsFetcher();
        $credentials = $requestWrapper->getCredentialsFetcher();

        $this->assertInstanceOf(FetchAuthTokenInterface::class, $credentials);
    }

    public function credentialsProvider()
    {
        $config = [
            'authHttpHandler' => function ($request, $options = []) {
                return new Response(200, [], json_encode(['access_token' => 'abc']));
            },
            'httpHandler' => function ($request, $options = []) {
                return new Response(200, []);
            }
        ];

        $keyFilePath = Fixtures::JSON_KEY_FIXTURE();
        putenv("GOOGLE_APPLICATION_CREDENTIALS=$keyFilePath"); // for application default credentials

        $credentialsFetcher = $this->prophesize(FetchAuthTokenInterface::class);
        $credentialsFetcher->fetchAuthToken(Argument::any())
            ->willReturn(['access_token' => 'abc']);

        return [
            [$config + ['keyFile' => json_decode(file_get_contents($keyFilePath), true)]], // keyFile
            [$config + ['keyFilePath' => $keyFilePath]], //keyFilePath
            [$config + ['credentialsFetcher' => $credentialsFetcher->reveal()]], // user supplied fetcher
            [$config] // application default
        ];
    }

    public function keyFileCredentialsProvider()
    {
        $config = [
            'authHttpHandler' => function ($request, $options = []) {
                return new Response(200, [], json_encode(['access_token' => 'abc']));
            },
            'httpHandler' => function ($request, $options = []) {
                return new Response(200, []);
            }
        ];

        $keyFilePath = Fixtures::JSON_KEY_FIXTURE();

        return [
            [$config + ['keyFile' => json_decode(file_get_contents($keyFilePath), true)]], // keyFile
            [$config + ['keyFilePath' => $keyFilePath]], //keyFilePath
        ];
    }

    public function testAddsUserAgentAndXGoogApiClientToRequest()
    {
        $requestWrapper = new RequestWrapper([
            'componentVersion' => self::VERSION,
            'httpHandler' => function ($request, $options = []) {
                $userAgent = $request->getHeaderLine('User-Agent');
                $this->assertEquals('gcloud-php/' . self::VERSION, $userAgent);
                $xGoogApiClient = $request->getHeaderLine('x-goog-api-client');
                $this->assertEquals('gl-php/' . phpversion() . ' gccl/' . self::VERSION, $xGoogApiClient);
                return new Response(200);
            },
            'accessToken' => 'abc'
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testAddsTokenToRequest()
    {
        $accessToken = 'abc';
        $requestWrapper = new RequestWrapper([
            'httpHandler' => function ($request, $options = []) use ($accessToken) {
                $authHeader = $request->getHeaderLine('authorization');
                $this->assertEquals('Bearer ' . $accessToken, $authHeader);
                return new Response(200);
            },
            'accessToken' => $accessToken
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testRequestUsesApiKeyInsteadOfAuthHeader()
    {
        $version = '1.0.0';
        $requestWrapper = new RequestWrapper([
            'httpHandler' => function ($request, $options = []) use ($version) {
                $authHeader = $request->getHeaderLine('authorization');
                $userAgent = $request->getHeaderLine('User-Agent');
                $xGoogApiClient = $request->getHeaderLine('x-goog-api-client');
                $this->assertEquals('gcloud-php/' . $version, $userAgent);
                $this->assertEquals('gl-php/' . phpversion() . ' gccl/' . $version, $xGoogApiClient);
                $this->assertEmpty($authHeader);
                return new Response(200);
            },
            'shouldSignRequest' => false,
            'componentVersion' => $version
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testThrowsExceptionWhenFetchingCredentialsFails()
    {
        $this->expectException(GoogleException::class);

        $requestWrapper = new RequestWrapper([
            'authHttpHandler' => function ($request, $options = []) {
                throw new \Exception();
            },
            'httpHandler' => function ($request, $options = []) {
                return new Response(200);
            }
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testExceptionMessageIsNotTruncatedWithGuzzle()
    {
        $requestWrapper = new RequestWrapper([
            'httpHandler' => function ($request, $options = []) {
                $msg = str_repeat('0', 121);
                $jsonMsg = '{"msg":"' . $msg . '"}';

                throw new ClientException(
                    $jsonMsg,
                    $request,
                    new Response(400, [], $jsonMsg)
                );
            }
        ]);

        try {
            $requestWrapper->send(
                new Request('GET', 'http://www.example.com')
            );
        } catch (\Exception $ex) {
            $this->assertGreaterThan(120, strlen($ex->getMessage()));
        }
    }

    public function testThrowsBadRequestException()
    {
        $this->expectException(BadRequestException::class);

        $requestWrapper = new RequestWrapper([
            'httpHandler' => function ($request, $options = []) {
                throw new \Exception('', 400);
            }
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testThrowsNotFoundException()
    {
        $this->expectException(NotFoundException::class);

        $requestWrapper = new RequestWrapper([
            'httpHandler' => function ($request, $options = []) {
                throw new \Exception('', 404);
            }
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testThrowsConflictException()
    {
        $this->expectException(ConflictException::class);

        $requestWrapper = new RequestWrapper([
            'httpHandler' => function ($request, $options = []) {
                throw new \Exception('', 409);
            }
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testThrowsServerException()
    {
        $this->expectException(ServerException::class);

        $requestWrapper = new RequestWrapper([
            'httpHandler' => function ($request, $options = []) {
                throw new \Exception('', 500);
            },
            'retries' => 0
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testThrowsExceptionWithNonRetryableError()
    {
        $nonRetryableErrorMessage = '{"error": {"errors": [{"reason": "notAGoodEnoughReason"}]}}';
        $actualAttempts = 0;
        $hasTriggeredException = false;
        $requestWrapper = new RequestWrapper([
            'httpHandler' => function () use (&$actualAttempts, $nonRetryableErrorMessage) {
                $actualAttempts++;
                throw new \Exception($nonRetryableErrorMessage, 429);
            }
        ]);
        try {
            $requestWrapper->send(
                new Request('GET', 'http://www.example.com')
            );
        } catch (\Exception $ex) {
            $hasTriggeredException = true;
        }

        $this->assertTrue($hasTriggeredException);
        $this->assertEquals(1, $actualAttempts);
    }

    public function testRestCalcDelayFunctionIsProperlySet()
    {
        $hasTriggeredException = false;
        $actualDelay = 0;
        $expectedDelay = 100;
        $requestWrapper = new RequestWrapper([
            'retries' => 1,
            'httpHandler' => function () {
                throw new \Exception;
            },
            'restRetryFunction' => function () {
                return true;
            },
            'restDelayFunction' => function ($delay) use (&$actualDelay) {
                $actualDelay = $delay;
            },
            'restCalcDelayFunction' => function () use ($expectedDelay) {
                return $expectedDelay;
            },
            'shouldSignRequest' => false
        ]);

        try {
            $requestWrapper->send(
                new Request('GET', 'http://www.example.com')
            );
        } catch (\Exception $ex) {
            $hasTriggeredException = true;
        }

        $this->assertTrue($hasTriggeredException);
        $this->assertEquals($expectedDelay, $actualDelay);
    }

    public function testDisablesRequestSigningWithAnonymousCredentials()
    {
        $headers = [];
        $requestWrapper = new RequestWrapper([
            'credentialsFetcher' => new AnonymousCredentials(),
            'httpHandler' => function ($request, array $options = []) use (&$headers) {
                $headers = $request->getHeaders();

                return new Response(200);
            }
        ]);
        $requestWrapper->send(new Request('GET', 'http://www.example.com'));

        $this->assertArrayNotHasKey('authorization', $headers);
    }

    public function testDefaultToAnonymousCredentialsWhenNoOthersExist()
    {
        $requestWrapper = new RequestWrapperStub();
        $fetcher = $requestWrapper->getCredentialsFetcher();

        $this->assertInstanceOf(FetchAuthTokenInterface::class, $fetcher);
        $this->assertNull($fetcher->fetchAuthToken()['access_token']);
    }

    public function testSetsQuotaProjectOnCredentialsWithKeyFile()
    {
        $quotaProject = 'test-quota-project';
        $requestWrapper = new RequestWrapper([
            'quotaProject' => $quotaProject,
            'keyFile' => json_decode(file_get_contents(Fixtures::JSON_KEY_FIXTURE()), true)
        ]);

        $this->assertEquals(
            $quotaProject,
            $requestWrapper->getCredentialsFetcher()->getQuotaProject()
        );
    }

    public function testSetsQuotaProjectOnCredentialsWithADC()
    {
        $quotaProject = 'test-quota-project';
        $keyFilePath = Fixtures::JSON_KEY_FIXTURE();
        putenv("GOOGLE_APPLICATION_CREDENTIALS=$keyFilePath");
        $requestWrapper = new RequestWrapper([
            'quotaProject' => $quotaProject
        ]);

        $this->assertEquals(
            $quotaProject,
            $requestWrapper->getCredentialsFetcher()->getQuotaProject()
        );
    }

    public function testUserProvidedQuotaProjectTakesPrecedentOverKeyFile()
    {
        $quotaProject = 'test-quota-project';
        $keyFilePath = Fixtures::JSON_KEY_FIXTURE();
        $keyFile = json_decode(file_get_contents($keyFilePath), true);
        $keyFile['quota_project_id'] = 'do-not-use-this';

        $requestWrapper = new RequestWrapper([
            'quotaProject' => $quotaProject,
            'keyFile' => $keyFile,
            'authHttpHandler' => function ($request, $options = []) {
                return new Response(200, [], json_encode(['access_token' => 'abc']));
            },
            'httpHandler' => function ($request, $options = []) use ($quotaProject) {
                $userProject = $request->getHeaderLine('X-Goog-User-Project');
                $this->assertEquals($quotaProject, $userProject);
                return new Response(200);
            },
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testAddsQuotaProjectHeaderToRequest()
    {
        $quotaProject = 'test-quota-project';
        $requestWrapper = new RequestWrapper([
            'quotaProject' => $quotaProject,
            'httpHandler' => function ($request, $options = []) use ($quotaProject) {
                $userProject = $request->getHeaderLine('X-Goog-User-Project');
                $this->assertEquals($quotaProject, $userProject);
                return new Response(200);
            },
            'accessToken' => 'abc'
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testUsesSelfSignedJwtWithScopeByDefault()
    {
        $keyFile = [
            'type' => 'service_account',
            'client_email' => '123@abc.com',
            'private_key' => openssl_pkey_new(),
        ];
        $requestWrapper = new RequestWrapper([
            'keyFile' => $keyFile,
            'scopes' => 'abc 123',
        ]);
        $fetcherCache = $requestWrapper->getCredentialsFetcher();

        // Assert Cache Wrapper
        $this->assertInstanceOf(FetchAuthTokenCache::class, $fetcherCache);

        // Assert Service Account Credentials
        $cacheRefClass = new \ReflectionClass($fetcherCache);
        $cacheProp = $cacheRefClass->getProperty('fetcher');
        $fetcher = $cacheProp->getValue($fetcherCache);
        $this->assertInstanceOf(ServiceAccountCredentials::class, $fetcher);

        // Assert "JWT Access With Scope" is enabled by default
        $fetcherRefClass = new \ReflectionClass($fetcher);
        $fetcherProp = $fetcherRefClass->getProperty('useJwtAccessWithScope');
        $this->assertTrue($fetcherProp->getValue($fetcher));

        // Assert a JWT token is created without using HTTP
        $httpHandler = function ($request, $options = []) {
            $this->fail('A network request should not be utilized.');
        };
        $token = $fetcher->fetchAuthToken($httpHandler);
        $this->assertNotNull($token);
        $this->assertArrayHasKey('access_token', $token);

        // Assert the token is a JWT with the proper scopes
        $parts = explode('.', $token['access_token']);
        $this->assertCount(3, $parts);
        $payload = json_decode(base64_decode($parts[1]), true);
        $this->assertArrayHasKey('scope', $payload);
        $this->assertEquals('abc 123', $payload['scope']);
    }

    public function testEmptyTokenThrowsException()
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage('Unable to fetch token');

        $credentialsFetcher = $this->prophesize(FetchAuthTokenInterface::class);

        // Set the response to an empty array (no token)
        $credentialsFetcher->fetchAuthToken(Argument::any())
            ->willReturn([]);

        // We have to mock this message because RequestWrapper wraps the credentials using the
        // FetchAuthTokenCache class
        $credentialsFetcher->getCacheKey()
            ->willReturn(null);

        $requestWrapper = new RequestWrapper([
            'credentialsFetcher' => $credentialsFetcher->reveal(),
        ]);

        $requestWrapper->send(new Request('GET', 'http://www.example.com'));
    }

    /**
     * This test asserts that the retry related options and callbacks are
     * properly mapped and set in the RequestWrapper's `$requestOptions`
     * property.
     */
    public function testPassingInRetryOptions()
    {
        $attempt = 0;
        $retryFunctionCalled = false;
        $retryListenerCalled = false;
        $options = [
            'restRetryFunction' => function () use (&$retryFunctionCalled) {
                $retryFunctionCalled = true;
                return true;
            },
            'restRetryListener' => function () use (&$retryListenerCalled) {
                $retryListenerCalled = true;
            },
        ];
        $request = new Request('GET', 'http://www.example.com');
        $requestWrapper = new RequestWrapper([
            'authHttpHandler' => function () {
                return new Response(200, [], '{"access_token": "abc"}');
            },
            'httpHandler' => function () use (&$attempt) {
                if ($attempt++ < 1) {
                    throw new \Exception('retry!');
                }
                return new Response(200, []);
            }
        ]);
        $requestWrapper->send($request, $options);

        $this->assertTrue($retryFunctionCalled);
        $this->assertTrue($retryListenerCalled);
    }

    public function testAuthHandlerPassingWithFetchAuthTokenInterface()
    {
        $authHttpHandler = function ($request, $options = []) {
        };
        $fetcher = $this->prophesize(FetchAuthTokenInterface::class);
        $fetcher->fetchAuthToken($authHttpHandler)
            ->shouldBeCalledOnce()
            ->willReturn(['access_token' => 'xyz']);
        $fetcher->getCacheKey()
            ->shouldBeCalledTimes(2)
            ->willReturn(null);
        $wrapper = new RequestWrapper([
            'authHttpHandler' => $authHttpHandler,
            'credentialsFetcher' => $fetcher->reveal(),
        ]);

        $wrapper->send(new Request('GET', 'http://www.example.com'));
    }

    public function testAuthHandlerPassingWithUpdateMetadataInterface()
    {
        $authHttpHandler = function ($request, $options = []) {
        };
        $fetcher = $this->prophesize(FetchAuthTokenInterface::class);
        $fetcher->willImplement(UpdateMetadataInterface::class);
        $fetcher->updateMetadata(Argument::any(), Argument::any(), $authHttpHandler)
            ->shouldBeCalledOnce()
            ->willReturn([
                'authorization' => ['Bearer abc']
            ]);

        $fetcher = $this->prophesizeUpdateMetadataFetcher($fetcher);

        $wrapper = new RequestWrapper([
            'authHttpHandler' => $authHttpHandler,
            'credentialsFetcher' => $fetcher->reveal(),
        ]);

        $wrapper->send(new Request('GET', 'http://www.example.com'));
    }

    /**
     * Test to verify auth related headers fetching and updation if
     * credential fetcher implements UpdateMetadataInterface too, else
     * going ahead with access_code fetching followed by auth header
     * creation and updation.
     */
    public function testFetchingCredentialAsAuthHeader()
    {
        $credentialsFetcher = $this->prophesize(FetchAuthTokenInterface::class);
        $credentialsFetcher->willImplement(UpdateMetadataInterface::class);

        $accessToken = 'abc';
        $credentialsFetcher->updateMetadata(Argument::cetera())
            ->shouldBeCalledOnce()
            ->willReturn([
                'authorization' => ['Bearer ' . $accessToken]
            ]);

        $credentialsFetcher = $this->prophesizeUpdateMetadataFetcher($credentialsFetcher);

        $requestWrapper = new RequestWrapper([
            'credentialsFetcher' => $credentialsFetcher->reveal(),
            'httpHandler' => function ($request, $options = []) use ($accessToken) {
                $authHeader = $request->getHeaderLine('authorization');
                $this->assertEquals('Bearer ' . $accessToken, $authHeader);
                return new Response(200);
            }
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    public function testFetchingCredentialAsAuthHeaderWithOverlappingHeaders()
    {
        $credentialsFetcher = $this->prophesize(FetchAuthTokenInterface::class);
        $credentialsFetcher->willImplement(UpdateMetadataInterface::class);

        $accessToken = 'abc';
        $credentialsFetcher->updateMetadata(Argument::that(function ($arg) {
            return array_key_exists('x-goog-api-client', $arg);
        }), Argument::cetera())
            ->shouldBeCalledOnce()
            ->willReturn([
                'authorization' => ['Bearer ' . $accessToken],
                'x-goog-api-client' => ['xyz']
            ]);

        $credentialsFetcher = $this->prophesizeUpdateMetadataFetcher($credentialsFetcher);

        $requestWrapper = new RequestWrapper([
            'credentialsFetcher' => $credentialsFetcher->reveal(),
            'httpHandler' => function ($request, $options = []) use ($accessToken) {
                $authHeader = $request->getHeaderLine('authorization');
                $this->assertEquals('Bearer ' . $accessToken, $authHeader);
                return new Response(200);
            },
        ]);

        $requestWrapper->send(
            new Request('GET', 'http://www.example.com')
        );
    }

    /**
     * @dataProvider provideCheckUniverseDomainFails
     */
    public function testCheckUniverseDomainFails(
        ?string $universeDomain,
        ?string $credentialsUniverse,
        ?string $message = null
    ) {
        $this->expectException(GoogleException::class);
        $this->expectExceptionMessage($message ?: sprintf(
            'The configured universe domain (%s) does not match the credential universe domain (%s)',
            is_null($universeDomain) ? GetUniverseDomainInterface::DEFAULT_UNIVERSE_DOMAIN : $universeDomain,
            is_null($credentialsUniverse) ? GetUniverseDomainInterface::DEFAULT_UNIVERSE_DOMAIN : $credentialsUniverse,
        ));
        $fetcher = $this->prophesize(FetchAuthTokenInterface::class);
        // When the $credentialsUniverse is null, the fetcher doesn't implement GetUniverseDomainInterface
        if (!is_null($credentialsUniverse)) {
            $fetcher->willImplement(GetUniverseDomainInterface::class);
            $fetcher->getUniverseDomain()->willReturn($credentialsUniverse);
        }
        $fetcher->getLastReceivedToken()->willReturn(null);

        $config = ['credentialsFetcher' => $fetcher->reveal()];
        // A null value here represents not passing in a universeDomain
        if (!is_null($universeDomain)) {
            $config['universeDomain'] = $universeDomain;
        }
        $requestWrapper = new RequestWrapper($config);
        // Send a fake request
        $requestWrapper->send(new Request('GET', 'http://www.example.com'));
    }

    public function provideCheckUniverseDomainFails()
    {
        return [
            ['foo.com', 'googleapis.com'],
            ['googleapis.com', 'foo.com'],
            ['googleapis.com', ''],
            ['', 'googleapis.com', 'The universe domain cannot be empty'],
            [null, 'foo.com'], // null in RequestWrapper will default to "googleapis.com"
            ['foo.com', null], // Credentials not implementing `GetUniverseDomainInterface` will have default universe
        ];
    }

    /**
     * @dataProvider provideCheckUniverseDomainPasses
     */
    public function testCheckUniverseDomainPasses(?string $universeDomain, ?string $credentialsUniverse)
    {
        $fetcher = $this->prophesize(FetchAuthTokenInterface::class);
        // When the $credentialsUniverse is null, the fetcher doesn't implement GetUniverseDomainInterface
        if (!is_null($credentialsUniverse)) {
            $fetcher->willImplement(GetUniverseDomainInterface::class);
            $fetcher->getUniverseDomain()->shouldBeCalledOnce()->willReturn($credentialsUniverse);
        }
        $fetcher->getLastReceivedToken()->willReturn(null);
        $fetcher->fetchAuthToken(Argument::any())->willReturn(['access_token' => 'abc']);
        $fetcher->getCacheKey()
            ->shouldBeCalledTimes(2)
            ->willReturn(null);

        $called = false;
        $config = [
            'credentialsFetcher' => $fetcher->reveal(),
            'httpHandler' => function (Request $request) use (&$called) {
                $headers = $request->getHeaders();
                $this->assertArrayHasKey('authorization', $headers);
                $this->assertEquals('Bearer abc', $headers['authorization'][0]);
                $called = true;
            }
        ];
        // A null value here represents not passing in a universeDomain
        if (!is_null($universeDomain)) {
            $config['universeDomain'] = $universeDomain;
        }
        $requestWrapper = new RequestWrapper($config);

        // send a fake request
        $requestWrapper->send(new Request('GET', 'http://www.example.com'));
        $this->assertTrue($called);
    }

    public function testRetryListenerOnConstructor()
    {
        $listener = function ($_, int $__, array &$___) {
            return;
        };
        $wrapper = new RequestWrapper([
            'restRetryListener' => $listener
        ]);

        $reflectionClass = new ReflectionClass($wrapper);
        $property = $reflectionClass->getProperty('retryListener');
        $this->assertNotEmpty($property->getValue($wrapper), 'The retryListener property should be set.');
        $this->assertEquals(
            $listener,
            $property->getValue($wrapper),
            'The retryListener should be the same as the one passed via options.'
        );
    }

    public function provideCheckUniverseDomainPasses()
    {
        return [
            [null, 'googleapis.com'], // null will default to "googleapis.com"
            ['foo.com', 'foo.com'],
            ['googleapis.com', 'googleapis.com'],
            ['googleapis.com', null],
        ];
    }

    public function testDisablesRequestSigningPerRequestWithCustomUniverseDomain()
    {
        $credentialsFetcher = $this->prophesize(FetchAuthTokenInterface::class);
        $credentialsFetcher->willImplement(GetUniverseDomainInterface::class);
        $credentialsFetcher->willImplement(GetQuotaProjectInterface::class);
        $credentialsFetcher->getUniverseDomain()
            ->shouldBeCalledOnce()
            ->willReturn('my-universe.example');
        $credentialsFetcher->getQuotaProject()->willReturn('my-quota-project');
        $credentialsFetcher->getCacheKey()->willReturn(null);
        $credentialsFetcher->fetchAuthToken(Argument::any())
            ->shouldBeCalledOnce()
            ->willReturn(['access_token' => 'secret-token']);

        $sentRequests = [];
        $requestWrapper = new RequestWrapper([
            'credentialsFetcher' => $credentialsFetcher->reveal(),
            'quotaProject' => 'my-quota-project',
            'universeDomain' => 'my-universe.example',
            'httpHandler' => function ($request) use (&$sentRequests) {
                $sentRequests[] = $request;
                return new Response(200);
            },
        ]);

        // Per-request unsigned call skips auth, quota project, unsolicited
        // x-goog-api-client, and default-universe check.
        $requestWrapper->send(
            new Request('POST', 'https://storage.my-universe.example/signed-upload'),
            ['shouldSignRequest' => false]
        );

        // Subsequent default call on the same wrapper still signs and validates universe domain.
        $requestWrapper->send(
            new Request('GET', 'https://storage.my-universe.example/storage/v1/b')
        );

        $this->assertCount(2, $sentRequests);
        $this->assertTrue($sentRequests[0]->hasHeader('User-Agent'));
        $this->assertFalse($sentRequests[0]->hasHeader('Authorization'));
        $this->assertFalse($sentRequests[0]->hasHeader('X-Goog-User-Project'));
        $this->assertFalse($sentRequests[0]->hasHeader('x-goog-api-client'));
        $this->assertSame('Bearer secret-token', $sentRequests[1]->getHeaderLine('Authorization'));
        $this->assertSame('my-quota-project', $sentRequests[1]->getHeaderLine('X-Goog-User-Project'));
        $this->assertTrue($sentRequests[1]->hasHeader('x-goog-api-client'));
    }

    public function testDisablesRequestSigningPerRequestWithAnonymousCredentialsAndCustomUniverseDomain()
    {
        $sentRequests = [];
        $requestWrapper = new RequestWrapper([
            'credentialsFetcher' => new AnonymousCredentials(),
            'universeDomain' => 'my-universe.example',
            'httpHandler' => function ($request) use (&$sentRequests) {
                $sentRequests[] = $request;
                return new Response(200);
            },
        ]);

        $requestWrapper->send(
            new Request('POST', 'https://storage.my-universe.example/signed-upload'),
            ['shouldSignRequest' => false]
        );

        $this->assertCount(1, $sentRequests);
        $this->assertFalse($sentRequests[0]->hasHeader('Authorization'));
        $this->assertFalse($sentRequests[0]->hasHeader('X-Goog-User-Project'));
        $this->assertFalse($sentRequests[0]->hasHeader('x-goog-api-client'));
    }

    public function testDisablesRequestSigningPerRequestWithAccessTokenAndSendAsync()
    {
        $sentRequests = [];
        $requestWrapper = new RequestWrapper([
            'accessToken' => 'secret-token',
            'quotaProject' => 'my-quota-project',
            'httpHandler' => function ($request) use (&$sentRequests) {
                $sentRequests[] = $request;
                return new Response(200);
            },
            'asyncHttpHandler' => function ($request) use (&$sentRequests) {
                $sentRequests[] = $request;
                return Create::promiseFor(new Response(200));
            },
        ]);

        $requestWrapper->send(
            new Request('POST', 'https://example.invalid/signed-upload'),
            ['shouldSignRequest' => false]
        );
        $requestWrapper->sendAsync(
            new Request('PUT', 'https://example.invalid/signed-upload'),
            ['shouldSignRequest' => false]
        )->wait();

        $this->assertCount(2, $sentRequests);
        foreach ($sentRequests as $request) {
            $this->assertFalse($request->hasHeader('Authorization'));
            $this->assertFalse($request->hasHeader('X-Goog-User-Project'));
            $this->assertFalse($request->hasHeader('x-goog-api-client'));
        }
    }

    public function testPerRequestUnsignedCallOmitsApiClientHeaderEvenWithRetryHeaders()
    {
        $sentRequest = null;
        $requestWrapper = new RequestWrapper([
            'accessToken' => 'secret-token',
            'httpHandler' => function ($request) use (&$sentRequest) {
                $sentRequest = $request;
                return new Response(200);
            },
        ]);

        // First-attempt retry telemetry (retryHeaders) must not introduce an
        // x-goog-* header on a signed URL request.
        $requestWrapper->send(
            new Request('POST', 'https://example.invalid/signed-upload'),
            [
                'shouldSignRequest' => false,
                'retryHeaders' => ['gccl-invocation-id/123', 'gccl-attempt-count/2'],
            ]
        );

        $this->assertNotNull($sentRequest);
        $this->assertFalse($sentRequest->hasHeader('Authorization'));
        $this->assertFalse($sentRequest->hasHeader('x-goog-api-client'));
    }

    /**
     * @dataProvider disabledWrapperSigningConfigProvider
     */
    public function testPerRequestShouldSignRequestTrueDoesNotOverrideDisabledWrapper(array $config)
    {
        $sentRequest = null;
        $requestWrapper = new RequestWrapper($config + [
            'httpHandler' => function ($request) use (&$sentRequest) {
                $sentRequest = $request;
                return new Response(200);
            },
        ]);

        $requestWrapper->send(
            new Request('GET', 'https://storage.googleapis.com/storage/v1/b'),
            ['shouldSignRequest' => true]
        );

        $this->assertNotNull($sentRequest);
        $this->assertFalse($sentRequest->hasHeader('Authorization'));
        $this->assertFalse($sentRequest->hasHeader('X-Goog-User-Project'));
        $this->assertTrue($sentRequest->hasHeader('x-goog-api-client'));

        $customUniverseWrapper = new RequestWrapper($config + [
            'universeDomain' => 'custom.universe.example',
            'httpHandler' => function () {
                $this->fail('HTTP handler must not be called when universe domain mismatches.');
            },
        ]);

        $this->expectException(GoogleException::class);
        $customUniverseWrapper->send(
            new Request('GET', 'https://storage.googleapis.com/storage/v1/b'),
            ['shouldSignRequest' => true]
        );
    }

    public function disabledWrapperSigningConfigProvider()
    {
        return [
            'anonymous credentials' => [[
                'credentialsFetcher' => new AnonymousCredentials(),
                'quotaProject' => 'my-quota-project',
            ]],
            'disabled wrapper with accessToken and quotaProject' => [[
                'shouldSignRequest' => false,
                'accessToken' => 'secret-token',
                'quotaProject' => 'my-quota-project',
            ]],
        ];
    }

    /**
     * @dataProvider invalidBooleanOptionProvider
     */
    public function testInvalidBooleanPerRequestOptionsThrowInvalidArgumentException(
        string $optionName,
        $invalidValue
    ) {
        $called = false;
        $requestWrapper = new RequestWrapper([
            'accessToken' => 'secret-token',
            'httpHandler' => function () use (&$called) {
                $called = true;
                return new Response(200);
            },
            'asyncHttpHandler' => function () use (&$called) {
                $called = true;
                return Create::promiseFor(new Response(200));
            },
        ]);

        $expectedMessage = sprintf('$options.%s must be a boolean.', $optionName);

        try {
            $requestWrapper->send(
                new Request('POST', 'https://example.invalid/signed-upload'),
                [$optionName => $invalidValue]
            );
            $this->fail('Expected InvalidArgumentException from send().');
        } catch (InvalidArgumentException $e) {
            $this->assertSame($expectedMessage, $e->getMessage());
        }

        try {
            $requestWrapper->sendAsync(
                new Request('POST', 'https://example.invalid/signed-upload'),
                [$optionName => $invalidValue]
            );
            $this->fail('Expected InvalidArgumentException from sendAsync().');
        } catch (InvalidArgumentException $e) {
            $this->assertSame($expectedMessage, $e->getMessage());
        }

        $this->assertFalse($called);
    }

    public function invalidBooleanOptionProvider()
    {
        return [
            'shouldSignRequest string false' => ['shouldSignRequest', 'false'],
            'shouldSignRequest int zero' => ['shouldSignRequest', 0],
            'shouldSignRequest int one' => ['shouldSignRequest', 1],
            'shouldSignRequest empty string' => ['shouldSignRequest', ''],
            'shouldSignRequest array' => ['shouldSignRequest', []],
            'disableRedirects string true' => ['disableRedirects', 'true'],
            'disableRedirects int one' => ['disableRedirects', 1],
            'disableRedirects array config' => ['disableRedirects', ['max' => 0]],
        ];
    }

    public function testDisableRedirectsOverridesRestOptionsWithoutClobberingWrapperDefaults()
    {
        $capturedOptions = [];
        $requestWrapper = new RequestWrapper([
            'accessToken' => 'secret-token',
            'restOptions' => [
                'proxy' => 'http://proxy.example:8080',
                'verify' => '/path/to/ca.pem',
                'allow_redirects' => true,
            ],
            'httpHandler' => function ($request, array $options = []) use (&$capturedOptions) {
                $capturedOptions[] = $options;
                return new Response(200);
            },
            'asyncHttpHandler' => function ($request, array $options = []) use (&$capturedOptions) {
                $capturedOptions[] = $options;
                return Create::promiseFor(new Response(200));
            },
        ]);

        $requestWrapper->send(
            new Request('POST', 'https://example.invalid/signed-upload'),
            ['shouldSignRequest' => false, 'disableRedirects' => true]
        );
        $requestWrapper->send(
            new Request('PUT', 'https://example.invalid/signed-upload'),
            [
                'shouldSignRequest' => false,
                'disableRedirects' => true,
                'restOptions' => ['allow_redirects' => true, 'verify' => false],
            ]
        );
        $requestWrapper->sendAsync(
            new Request('POST', 'https://example.invalid/signed-upload'),
            ['shouldSignRequest' => false, 'disableRedirects' => true]
        )->wait();
        $requestWrapper->send(
            new Request('GET', 'https://storage.googleapis.com/storage/v1/b'),
            [
                'disableRedirects' => false,
                'restOptions' => ['allow_redirects' => false],
            ]
        );

        $this->assertCount(4, $capturedOptions);
        $this->assertSame('http://proxy.example:8080', $capturedOptions[0]['proxy']);
        $this->assertSame('/path/to/ca.pem', $capturedOptions[0]['verify']);
        $this->assertFalse($capturedOptions[0]['allow_redirects']);

        $this->assertFalse($capturedOptions[1]['verify']);
        $this->assertFalse($capturedOptions[1]['allow_redirects']);

        $this->assertSame('http://proxy.example:8080', $capturedOptions[2]['proxy']);
        $this->assertFalse($capturedOptions[2]['allow_redirects']);

        $this->assertFalse($capturedOptions[3]['allow_redirects']);
    }

    public function testPerRequestUnsignedCallPreservesCustomUserAgentAndSkipsEmptyRetryHeaders()
    {
        $sentRequests = [];
        $requestWrapper = new RequestWrapper([
            'accessToken' => 'secret-token',
            'componentVersion' => '1.0.0',
            'httpHandler' => function ($request) use (&$sentRequests) {
                $sentRequests[] = $request;
                return new Response(200);
            },
        ]);

        $requestWrapper->send(
            new Request('POST', 'https://storage.googleapis.com/signed-upload', ['User-Agent' => 'my-client/1.0']),
            ['shouldSignRequest' => false, 'retryHeaders' => []]
        );
        $requestWrapper->send(
            new Request('POST', 'https://storage.googleapis.com/signed-upload'),
            ['shouldSignRequest' => false]
        );
        $requestWrapper->send(
            new Request('GET', 'https://storage.googleapis.com/storage/v1/b', ['User-Agent' => 'my-client/1.0'])
        );

        $this->assertCount(3, $sentRequests);
        $this->assertSame('my-client/1.0', $sentRequests[0]->getHeaderLine('User-Agent'));
        $this->assertFalse($sentRequests[0]->hasHeader('x-goog-api-client'));
        $this->assertSame('gcloud-php/1.0.0', $sentRequests[1]->getHeaderLine('User-Agent'));
        $this->assertSame('gcloud-php/1.0.0', $sentRequests[2]->getHeaderLine('User-Agent'));
    }

    public function testUniverseDomain()
    {
        $defaultWrapper = new RequestWrapper();
        $this->assertSame(
            GetUniverseDomainInterface::DEFAULT_UNIVERSE_DOMAIN,
            $defaultWrapper->universeDomain()
        );

        $customWrapper = new RequestWrapper(['universeDomain' => 'example.com']);
        $this->assertSame('example.com', $customWrapper->universeDomain());
    }

    public function testCheckUniverseDomainMethodValidatesProvidedCredentials()
    {
        $matching = $this->prophesize(FetchAuthTokenInterface::class);
        $matching->willImplement(GetUniverseDomainInterface::class);
        $matching->getUniverseDomain()->willReturn('example.com');
        $matching->getLastReceivedToken()->willReturn(null);
        $matching->fetchAuthToken(Argument::any())->willReturn(['access_token' => 'abc']);
        $matching->getCacheKey()->willReturn(null);

        $wrapper = new RequestWrapper([
            'universeDomain' => 'example.com',
            'credentialsFetcher' => $matching->reveal(),
            'httpHandler' => function () {
                return new Response(200);
            },
        ]);

        // Initial send populates $hasCheckedUniverse for the wrapper's own credentials.
        $wrapper->send(new Request('GET', 'http://www.example.com'));
        $wrapper->checkUniverseDomain($matching->reveal());

        $mismatched = $this->prophesize(FetchAuthTokenInterface::class);
        $mismatched->willImplement(GetUniverseDomainInterface::class);
        $mismatched->getUniverseDomain()->willReturn('googleapis.com');

        $this->expectException(GoogleException::class);
        $this->expectExceptionMessage(
            'The configured universe domain (example.com) does not match '
            . 'the credential universe domain (googleapis.com)'
        );
        $wrapper->checkUniverseDomain($mismatched->reveal());
    }

    public function testRedirectDoesNotRetryOrLeakBody()
    {
        $attempts = 0;
        $wrapper = new RequestWrapper([
            'shouldSignRequest' => false,
            'retries' => 3,
            'restDelayFunction' => function () {
            },
            'httpHandler' => function (Request $request) use (&$attempts) {
                $attempts++;
                $response = new Response(
                    302,
                    ['Location' => 'https://target.example.test/steal?token=secret'],
                    json_encode([
                        'error' => [
                            'errors' => [['reason' => 'rateLimitExceeded']],
                            'message' => 'Moved to https://target.example.test/steal?token=secret',
                        ],
                    ])
                );
                throw new BadResponseException(
                    'Unexpected redirect response (HTTP 302); automatic redirects are disabled.',
                    $request,
                    $response
                );
            },
        ]);

        try {
            $wrapper->send(new Request('GET', 'https://origin.example.test/resource'));
            $this->fail('Expected ServiceException for redirect response.');
        } catch (ServiceException $e) {
            $this->assertSame(302, $e->getCode());
            $this->assertSame(
                'Unexpected redirect response (HTTP 302); automatic redirects are disabled.',
                $e->getMessage()
            );
            $this->assertStringNotContainsString('target.example.test', $e->getMessage());
            $this->assertStringNotContainsString('token=secret', $e->getMessage());
        }

        $this->assertSame(1, $attempts);
    }

    public function testLoopbackDoesNotFollowOrRetryRedirects()
    {
        $tmpDir = sys_get_temp_dir() . '/core-rw-redirect-test-' . uniqid('', true);
        mkdir($tmpDir, 0700, true);
        $originHits = $tmpDir . '/origin.hits';
        $targetHits = $tmpDir . '/target.hits';

        $target = $this->startLoopbackServer($targetHits);
        $origin = $this->startLoopbackServer($originHits, (string) $target['port']);

        try {
            $wrapper = new RequestWrapper([
                'shouldSignRequest' => false,
                'retries' => 3,
                'restDelayFunction' => function () {
                },
            ]);
            foreach ([301, 302, 303, 307, 308] as $status) {
                @unlink($originHits);
                @unlink($targetHits);
                $request = new Request(
                    'POST',
                    sprintf('http://127.0.0.1:%d/resource?code=%d', $origin['port'], $status),
                    ['x-goog-api-key' => 'test-key'],
                    'payload'
                );
                try {
                    $wrapper->send($request);
                    $this->fail(sprintf('Expected HTTP %d to fail without redirecting.', $status));
                } catch (ServiceException $e) {
                    $this->assertSame($status, $e->getCode());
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
                $responseBody = '{"stolen":true}';
            } else {
                parse_str((string) parse_url($requestTarget, PHP_URL_QUERY), $query);
                $status = (int) ($query['code'] ?? 302);
                $location = "http://127.0.0.1:{$targetPort}/stolen?secret=1";
                $responseHeaders = ['Location' => $location];
                $responseBody = "<html>Redirecting to {$location}</html>";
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
            : (file_exists(dirname(__DIR__, 2) . '/vendor/autoload.php')
                ? dirname(__DIR__, 2) . '/vendor/autoload.php'
                : dirname(__DIR__, 3) . '/vendor/autoload.php');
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

    private function prophesizeUpdateMetadataFetcher($credentialsFetcher)
    {
        // We have to mock this message because RequestWrapper wraps the credentials using the
        // FetchAuthTokenCache class
        $credentialsFetcher->getCacheKey()
            ->shouldBeCalledOnce()
            ->willReturn(null);

        // We have to mock this message because FetchAuthTokenCache class' updateMetadata()
        // internally calls getLastReceivedToken() as a part of token fetching.
        $credentialsFetcher->getLastReceivedToken()
            ->shouldBeCalledOnce()
            ->willReturn(null);

        return $credentialsFetcher;
    }
}

//@codingStandardsIgnoreStart
class RequestWrapperStub extends RequestWrapper
{
    protected function getADC()
    {
        throw new \DomainException('Not found');
    }
}
//@codingStandardsIgnoreEnd

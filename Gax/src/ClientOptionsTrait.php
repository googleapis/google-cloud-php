<?php
declare(strict_types=1);

/*
 * Copyright 2024 Google LLC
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

namespace Google\ApiCore;

use Google\ApiCore\Options\ClientOptions;
use Google\Auth\ApplicationDefaultCredentials;
use Google\Auth\CredentialsLoader;
use Google\Auth\FetchAuthTokenInterface;
use Google\Auth\GetUniverseDomainInterface;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Common functions used to work with various clients.
 *
 * @internal
 */
trait ClientOptionsTrait
{
    use ArrayTrait;

    private static ?string $gapicVersionFromFile = null;
    private ?ClientOptions $clientOptions = null;

    private static function getGapicVersion(array|ClientOptions $options): string
    {
        $libVersion = $options instanceof ClientOptions
            ? $options->getLibVersion()
            : ($options['libVersion'] ?? null);
        if ($libVersion !== null) {
            return $libVersion;
        }
        if (!isset(self::$gapicVersionFromFile)) {
            self::$gapicVersionFromFile = AgentHeader::readGapicVersionFromFile(__CLASS__);
        }
        return self::$gapicVersionFromFile;
    }

    /**
     * Get default options. This function should be "overridden" by clients using late static
     * binding to provide default options to the client.
     *
     * @return array
     * @access private
     */
    private static function getClientDefaults()
    {
        return [];
    }

    /**
     * Resolve client options based on the client's default
     * ({@see ClientOptionsTrait::getClientDefaults}) and the default for all
     * Google APIs.
     *
     * 1. Set default client option values
     * 2. Set default logger (and log user-supplied configuration options)
     * 3. Set default transport configuration
     * 4. Use "defaultScopes" when custom endpoint is supplied
     * 5. Load mTLS from the environment if configured
     * 6. Resolve endpoint based on universe domain template when possible
     */
    private function buildClientOptions(array|ClientOptions $options): array
    {
        $extraOptions = [];
        if ($options instanceof ClientOptions) {
            $clientOptions = clone $options;
            $clientSuppliedOptions = $options->toArray();
        } else {
            if (array_key_exists('logger', $options)
                && $options['logger'] !== null
                && $options['logger'] !== false
                && !$options['logger'] instanceof LoggerInterface
            ) {
                throw new ValidationException(
                    'The "logger" option in the options array should be PSR-3 LoggerInterface compatible'
                );
            }
            $clientSuppliedOptions = $options;
            $clientOptions = $this->createClientOptions($options);
            $extraOptions = array_diff_key($options, $clientOptions->toArray(), ['serviceAddress' => true]);
        }

        $this->clientOptions = $clientOptions;

        $defaultOptions = self::getClientDefaults();
        $defaultApiEndpoint = $defaultOptions['apiEndpoint'] ?? null;

        // Keep track of the user-supplied API Endpoint
        $apiEndpoint = $clientOptions->getApiEndpoint();

        // Merge defaults wherever the user did not supply a value
        $clientOptions->setGapicVersion(
            $clientOptions->getGapicVersion()
                ?? $defaultOptions['gapicVersion']
                ?? self::getGapicVersion($clientOptions)
        );
        $clientOptions->setServiceName($clientOptions->getServiceName() ?? $defaultOptions['serviceName'] ?? null);
        if ($clientOptions->getDescriptorsConfigPath() === null && isset($defaultOptions['descriptorsConfigPath'])) {
            $clientOptions->setDescriptorsConfigPath($defaultOptions['descriptorsConfigPath']);
        }
        if ($clientOptions->getClientConfig() === [] && !empty($defaultOptions['clientConfig'])) {
            $clientOptions->setClientConfig($defaultOptions['clientConfig']);
        }
        $clientOptions->setDisableRetries(
            $clientOptions->getDisableRetries() || ($defaultOptions['disableRetries'] ?? false)
        );
        $clientOptions->setCredentials($clientOptions->getCredentials() ?? $defaultOptions['credentials'] ?? null);
        $clientOptions->setTransport($clientOptions->getTransport() ?? $defaultOptions['transport'] ?? null);
        $clientOptions->setVersionFile($clientOptions->getVersionFile() ?? $defaultOptions['versionFile'] ?? null);
        $clientOptions->setLibName($clientOptions->getLibName() ?? $defaultOptions['libName'] ?? null);
        $clientOptions->setLibVersion($clientOptions->getLibVersion() ?? $defaultOptions['libVersion'] ?? null);
        $clientOptions->setClientCertSource(
            $clientOptions->getClientCertSource() ?? $defaultOptions['clientCertSource'] ?? null
        );
        $clientOptions->setUniverseDomain(
            $clientOptions->getUniverseDomain() ?? $defaultOptions['universeDomain'] ?? null
        );
        $clientOptions->setApiKey($clientOptions->getApiKey() ?? $defaultOptions['apiKey'] ?? null);
        $clientOptions->setLogger($clientOptions->getLogger() ?? $defaultOptions['logger'] ?? null);

        // If logger is explicitly set to false, logging is disabled
        if ($clientOptions->getLogger() === null) {
            $clientOptions->setLogger(ApplicationDefaultCredentials::getDefaultLogger());
        }

        $logger = $clientOptions->getLogger();

        // Log the user supplied configuration.
        $this->logConfiguration($logger, $clientSuppliedOptions);

        $credentialsConfig = $clientOptions->getCredentialsConfig();
        if ($logger !== null) {
            $credentialsConfig['authHttpHandler'] = HttpHandlerFactory::build(
                logger: $logger
            );
        }
        $credentialsConfig += $defaultOptions['credentialsConfig'] ?? [];

        $supportedTransports = $this->supportedTransports();
        $transportConfig = $clientOptions->getTransportConfig();
        $defaultTransportConfig = $defaultOptions['transportConfig'] ?? [];

        if (in_array('grpc', $supportedTransports)) {
            $grpc = $transportConfig->getGrpc();
            $defaultGrpc = $defaultTransportConfig['grpc'] ?? [];
            $grpc->setStubOpts(
                $grpc->getStubOpts()
                + ($defaultGrpc['stubOpts'] ?? [])
                + ['grpc.service_config_disable_resolution' => 1]
            );
            if ($grpc->getChannel() === null && isset($defaultGrpc['channel'])) {
                $grpc->setChannel($defaultGrpc['channel']);
            }
            if ($grpc->getInterceptors() === [] && !empty($defaultGrpc['interceptors'])) {
                $grpc->setInterceptors($defaultGrpc['interceptors']);
            }
            if ($grpc->getClientCertSource() === null && isset($defaultGrpc['clientCertSource'])) {
                $grpc->setClientCertSource($defaultGrpc['clientCertSource']);
            }
            $grpc->setLogger($logger);
        }
        if (in_array('rest', $supportedTransports)) {
            $rest = $transportConfig->getRest();
            $defaultRest = $defaultTransportConfig['rest'] ?? [];
            if ($rest->getHttpHandler() === null && isset($defaultRest['httpHandler'])) {
                $rest->setHttpHandler($defaultRest['httpHandler']);
            }
            if ($rest->getClientCertSource() === null && isset($defaultRest['clientCertSource'])) {
                $rest->setClientCertSource($defaultRest['clientCertSource']);
            }
            if ($rest->getRestClientConfigPath() === null && isset($defaultRest['restClientConfigPath'])) {
                $rest->setRestClientConfigPath($defaultRest['restClientConfigPath']);
            }
            $rest->setLogger($logger);
        }
        if (in_array('grpc-fallback', $supportedTransports)) {
            $grpcFallback = $transportConfig->getGrpcFallback();
            $defaultGrpcFallback = $defaultTransportConfig['grpc-fallback'] ?? [];
            if ($grpcFallback->getHttpHandler() === null && isset($defaultGrpcFallback['httpHandler'])) {
                $grpcFallback->setHttpHandler($defaultGrpcFallback['httpHandler']);
            }
            if ($grpcFallback->getClientCertSource() === null && isset($defaultGrpcFallback['clientCertSource'])) {
                $grpcFallback->setClientCertSource($defaultGrpcFallback['clientCertSource']);
            }
            $grpcFallback->setLogger($logger);
        }

        // If an API endpoint is different from the default, ensure the "audience" does not conflict
        // with the custom endpoint by setting "user defined" scopes.
        if ($apiEndpoint
            && $apiEndpoint != $defaultApiEndpoint
            && empty($credentialsConfig['scopes'])
            && !empty($credentialsConfig['defaultScopes'])
        ) {
            $credentialsConfig['scopes'] = $credentialsConfig['defaultScopes'];
        }
        $clientOptions->setCredentialsConfig($credentialsConfig);

        // mTLS: detect and load the default clientCertSource if the environment variable
        // "GOOGLE_API_USE_CLIENT_CERTIFICATE" is true, and the cert source is available
        if ($clientOptions->getClientCertSource() === null && CredentialsLoader::shouldLoadClientCertSource()) {
            if ($defaultCertSource = CredentialsLoader::getDefaultClientCertSource()) {
                $clientOptions->setClientCertSource(function () use ($defaultCertSource) {
                    $cert = call_user_func($defaultCertSource);

                    // the key and the cert are returned in one string
                    return [$cert, $cert];
                });
            }
        }

        // mTLS: If no apiEndpoint has been supplied by the user, and either
        // GOOGLE_API_USE_MTLS_ENDPOINT tells us to, or mTLS is available, use the mTLS endpoint.
        if ($apiEndpoint === null && $this->shouldUseMtlsEndpoint($clientOptions) && $defaultApiEndpoint !== null) {
            $apiEndpoint = self::determineMtlsEndpoint($defaultApiEndpoint);
        }

        // If the user has not supplied a universe domain, use the environment variable if set.
        // Otherwise, use the default ("googleapis.com").
        $universeDomain = $clientOptions->getUniverseDomain()
            ?: getenv('GOOGLE_CLOUD_UNIVERSE_DOMAIN')
            ?: GetUniverseDomainInterface::DEFAULT_UNIVERSE_DOMAIN;
        $clientOptions->setUniverseDomain($universeDomain);

        // mTLS: It is not valid to configure mTLS outside of "googleapis.com" (yet)
        if ($clientOptions->getClientCertSource() !== null
            && $universeDomain !== GetUniverseDomainInterface::DEFAULT_UNIVERSE_DOMAIN
        ) {
            throw new ValidationException(
                'mTLS is not supported outside the "googleapis.com" universe'
            );
        }

        if ($apiEndpoint === null) {
            $apiEndpoint = defined('self::SERVICE_ADDRESS_TEMPLATE')
                ? str_replace('UNIVERSE_DOMAIN', $universeDomain, self::SERVICE_ADDRESS_TEMPLATE)
                : $defaultApiEndpoint;
        }

        $clientOptions->setApiEndpoint($apiEndpoint);

        return $clientOptions->toArray() + $extraOptions;
    }

    /**
     * Get the resolved ClientOptions for the client. This method is protected to support
     * use by customized clients.
     *
     * @access private
     * @return ?ClientOptions
     */
    protected function getClientOptions(): ?ClientOptions
    {
        return $this->clientOptions;
    }

    /**
     * Create the ClientOptions instance for the client. Customized clients may override
     * this method to return a ClientOptions subclass.
     *
     * @param array $options
     * @access private
     * @return ClientOptions
     */
    protected function createClientOptions(array $options): ClientOptions
    {
        return new ClientOptions($options);
    }

    private function shouldUseMtlsEndpoint(array|ClientOptions $options): bool
    {
        $mtlsEndpointEnvVar = getenv('GOOGLE_API_USE_MTLS_ENDPOINT');
        if ('always' === $mtlsEndpointEnvVar) {
            return true;
        }
        if ('never' === $mtlsEndpointEnvVar) {
            return false;
        }
        // For all other cases, assume "auto" and return true if clientCertSource exists
        return $options instanceof ClientOptions
            ? $options->getClientCertSource() !== null
            : !empty($options['clientCertSource']);
    }

    private static function determineMtlsEndpoint(string $apiEndpoint): string
    {
        $parts = explode('.', $apiEndpoint);
        if (count($parts) < 3) {
            return $apiEndpoint; // invalid endpoint!
        }
        return sprintf('%s.mtls.%s', array_shift($parts), implode('.', $parts));
    }

    /**
     * @param string|array|FetchAuthTokenInterface|HeaderCredentialsInterface|null $credentials
     * @param array $credentialsConfig
     * @param string $universeDomain
     * @return HeaderCredentialsInterface
     * @throws ValidationException
     */
    private function createCredentialsWrapper(
        string|array|FetchAuthTokenInterface|HeaderCredentialsInterface|null $credentials,
        array $credentialsConfig,
        string $universeDomain
    ): HeaderCredentialsInterface {
        if (is_null($credentials)) {
            return CredentialsWrapper::build($credentialsConfig, $universeDomain);
        }

        if (is_string($credentials) || is_array($credentials)) {
            return CredentialsWrapper::build(['keyFile' => $credentials] + $credentialsConfig, $universeDomain);
        }

        if ($credentials instanceof FetchAuthTokenInterface) {
            $authHttpHandler = $credentialsConfig['authHttpHandler'] ?? null;
            return new CredentialsWrapper($credentials, $authHttpHandler, $universeDomain);
        }

        return $credentials;
    }

    /**
     * This defaults to all three transports, which One-Platform supports.
     * Discovery clients should define this function and only return ['rest'].
     */
    private static function supportedTransports(): array
    {
        return ['grpc', 'grpc-fallback', 'rest'];
    }

    /**
     * @param null|false|LoggerInterface $logger
     * @param string $options
     */
    private function logConfiguration(null|false|LoggerInterface $logger, array $options): void
    {
        if (!$logger) {
            return;
        }

        $configurationLog = [
            'timestamp' => date(DATE_RFC3339),
            'severity' => strtoupper(LogLevel::DEBUG),
            'processId' => getmypid(),
            'jsonPayload' => [
                'serviceName' => self::SERVICE_NAME, // @phpstan-ignore-line
                'clientConfiguration' => $options,
            ]
        ];

        $logger->debug(json_encode($configurationLog));
    }
}

<?php
/*
 * Copyright 2026 Google LLC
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

namespace Google\ApiCore\ResumableUpload;

use Google\ApiCore\ApiException;
use Google\ApiCore\ApiStatus;
use Google\ApiCore\Call;
use Google\ApiCore\CredentialsWrapper;
use Google\ApiCore\Middleware\RetryMiddleware;
use Google\ApiCore\RetrySettings;
use Google\ApiCore\ValidationException;
use Google\Protobuf\Internal\Message;
use Google\Rpc\Code;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Uri;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;
use Throwable;

/**
 * Manages the REST transport and authentication credentials for resumable upload RPCs,
 * and executes the HTTP upload stream loop.
 * Instantiated during GAPIC client initialization when the service has resumable upload methods.
 *
 * @internal
 */
class ResumableUploadClient
{
    private const PHASE_STARTING = 'STARTING';
    private const PHASE_TRANSMITTING = 'TRANSMITTING';
    private const PHASE_FINALIZING = 'FINALIZING';
    private const PHASE_RECOVERY = 'RECOVERY';
    private const PHASE_DONE = 'DONE';
    private const DEFAULT_CHUNK_SIZE = 8388608;
    private const DEFAULT_TOTAL_TIMEOUT_MILLIS = 600000;
    private const MAX_RECOVERY_ATTEMPTS = 3;
    private const MILLIS_PER_SECOND = 1000;

    private ?ResponseInterface $finalResponse = null;
    /** @var callable|null */
    private $clock = null;

    /**
     * @param ResumableUploadTransportInterface $transport Transport implementing buildRequest and sendRawRequest.
     * @param CredentialsWrapper $credentialsWrapper The credentials wrapper from GAPIC client.
     * @param array $headers Custom headers to include with the initial upload request.
     * @param string $uploadPrefix Resumable upload path prefix (default: '/resumable/upload').
     */
    public function __construct(
        private ResumableUploadTransportInterface $transport,
        private CredentialsWrapper $credentialsWrapper,
        private array $headers = [],
        private string $uploadPrefix = '/resumable/upload'
    ) {
    }

    /**
     * For testing purposes only. Sets a custom clock callable returning float seconds.
     *
     * @param ?callable $clock
     * @internal
     */
    public function setClock(?callable $clock): void
    {
        $this->clock = $clock;
    }

    private function getMicrotime(): float
    {
        return $this->clock ? ($this->clock)() : microtime(true);
    }

    /**
     * Starts the resumable upload exchange using the provided data stream.
     *
     * @param ResumableUpload $upload
     * @param StreamInterface $dataStream
     * @param Call $call
     * @param array $callOptions {
     *     Optional.
     *
     *     @type array $headers Optional. Key-value array of custom HTTP headers to
     *           include with upload requests.
     *     @type int $timeoutMillis Optional. The timeout in milliseconds for the
     *           initial start call.
     *     @type RetrySettings|array $retrySettings Optional. Retry settings to use for the
     *           initial start call.
     * }
     * @param array $resumableUploadOptions {
     *     Optional.
     *
     *     @type int $chunkSize Optional. The size of each chunk to upload in bytes.
     *           Must be a multiple of 262144 (256 KB). Values smaller than the server's chunk
     *           granularity (typically 256 KB) will be rounded up to match the granularity.
     *           Defaults to 8388608 (8 MB).
     *     @type callable $progressCallback Optional. A callback function executed after
     *           every chunk upload or query. The callback should accept two arguments:
     *           (int $bytesUploaded, ResumableUpload $upload).
     *     @type int $totalTimeoutMillis Optional. The total timeout in milliseconds for the
     *           entire resumable upload operation. Defaults to 600000 (10 minutes) when stall
     *           control is not enabled; when stall control is enabled, no default is set.
     *     @type string $uploadUrl Optional. An existing resumable upload session URL
     *           to resume an upload across process restarts or interruptions.
     *     @type int $transferStallMinimumRate Optional. The minimum data transfer speed in
     *           MiB/s for stall control. Must be set together with transferStallTimeout.
     *     @type int $transferStallTimeout Optional. The stall timeout interval in seconds
     *           for stall control. Must be set together with transferStallMinimumRate.
     * }
     * @return Message
     * @throws ApiException
     */
    public function startUpload(
        ResumableUpload $upload,
        StreamInterface $dataStream,
        Call $call,
        array $callOptions = [],
        array $resumableUploadOptions = []
    ): Message {
        $this->finalResponse = null;
        $uploadUrl = $upload->getUploadUrl() ?? $resumableUploadOptions['uploadUrl'] ?? null;

        $stallRate = isset($resumableUploadOptions['transferStallMinimumRate'])
            ? (int) $resumableUploadOptions['transferStallMinimumRate']
            : null;
        $stallTimeout = isset($resumableUploadOptions['transferStallTimeout'])
            ? (int) $resumableUploadOptions['transferStallTimeout']
            : null;

        $stallControlEnabled = $stallRate > 0 && $stallTimeout > 0;
        $stallRate = $stallControlEnabled ? $stallRate : null;
        $stallTimeout = $stallControlEnabled ? $stallTimeout : null;

        $totalTimeoutMillis = $resumableUploadOptions['totalTimeoutMillis'] ?? self::DEFAULT_TOTAL_TIMEOUT_MILLIS;
        if ($stallControlEnabled && !isset($resumableUploadOptions['totalTimeoutMillis'])) {
            // stall control replaces the default global deadline
            $totalTimeoutMillis = null;
        }
        $globalDeadlineMs = $totalTimeoutMillis !== null
            ? $this->getMicrotime() * self::MILLIS_PER_SECOND + (float) $totalTimeoutMillis
            : null;

        $chunkSize = $resumableUploadOptions['chunkSize']
            ?? $upload->getChunkSize()
            ?? self::DEFAULT_CHUNK_SIZE;

        $state = new ResumableUploadState(
            $chunkSize,
            $resumableUploadOptions['progressCallback'] ?? null,
            $uploadUrl,
            $uploadUrl !== null ? self::PHASE_RECOVERY : self::PHASE_STARTING,
            $stallRate,
            $stallTimeout
        );
        $upload->setChunkSize($chunkSize);

        while ($state->phase !== self::PHASE_DONE) {
            $this->checkDeadline($state, $globalDeadlineMs);
            try {
                $state->phase = match ($state->phase) {
                    self::PHASE_STARTING => $call->getMessage() !== null
                        ? $this->phaseStarting(
                            $state,
                            $upload,
                            $dataStream,
                            $call,
                            $callOptions
                        )
                        : throw new ValidationException(
                            'A Call with request message is required when starting a new resumable upload.'
                        ),
                    self::PHASE_TRANSMITTING,
                    self::PHASE_FINALIZING => $this->phaseUploading(
                        $state,
                        $upload,
                        $dataStream,
                        $globalDeadlineMs
                    ),
                    self::PHASE_RECOVERY => $this->phaseRecovery(
                        $state,
                        $upload,
                        $dataStream,
                        $globalDeadlineMs
                    ),
                    default => throw new ApiException("Unexpected phase: {$state->phase}", 0, ApiStatus::INTERNAL),
                };
            } catch (Throwable $e) {
                $state->phase = $this->handleException(
                    $e,
                    $state,
                    $globalDeadlineMs
                );
            }
        }

        $decodeType = $call->getDecodeType();
        if ($decodeType === null || !class_exists($decodeType)) {
            throw new ValidationException('A valid decodeType is required on the Call object.');
        }

        if ($this->finalResponse === null) {
            throw new ApiException('No final response received from server.', 0, ApiStatus::INTERNAL);
        }

        $body = (string) $this->finalResponse->getBody();
        if ($body === '') {
            throw new ApiException('Final response body was empty.', 0, ApiStatus::INTERNAL);
        }

        /** @var Message $responseMessage */
        $responseMessage = new $decodeType();
        $responseMessage->mergeFromJsonString($body, true);

        return $responseMessage;
    }

    private function phaseStarting(
        ResumableUploadState $state,
        ResumableUpload $upload,
        StreamInterface $dataStream,
        Call $call,
        array $callOptions = []
    ): string {
        $headers = array_merge($this->headers, $callOptions['headers'] ?? []);
        $headers['X-Goog-Upload-Protocol'] = 'resumable';
        $headers['X-Goog-Upload-Command'] = 'start';
        if ($dataStream->getSize() !== null) {
            $headers['X-Goog-Upload-Header-Content-Length'] = (string) $dataStream->getSize();
        }

        $request = $this->transport->buildRequest($call->getMethod(), $call->getMessage(), $headers);

        // Add upload prefix
        $uri = $request->getUri();
        $request = $request->withUri($uri->withPath($this->uploadPrefix . $uri->getPath()));

        // Add retry settings
        $retrySettings = $callOptions['retrySettings'] ?? null;
        if ($retrySettings !== null && !$retrySettings instanceof RetrySettings) {
            $retrySettings = RetrySettings::constructDefault()->with($retrySettings);
        }

        // Make the request
        $response = $this->sendRequest($request, $callOptions['timeoutMillis'] ?? null, $retrySettings);
        if ($response->getStatusCode() !== 200) {
            $this->handleErrorResponse($response);
        }
        $urlHeader = $response->getHeaderLine('X-Goog-Upload-URL');
        if (!empty($urlHeader)) {
            $state->uploadUrl = $this->validateUploadUrl($request->getUri(), $urlHeader);
        }
        if ($state->uploadUrl !== null) {
            $upload->setUploadUrl($state->uploadUrl);
        }
        $granularityHeader = $response->getHeaderLine('X-Goog-Upload-Chunk-Granularity');
        $state->chunkGranularity = !empty($granularityHeader) ? (int) $granularityHeader : 1;
        if ($state->chunkGranularity > 0 && ($state->chunkSize % $state->chunkGranularity !== 0)) {
            $state->chunkSize = (int) (
                floor($state->chunkSize / $state->chunkGranularity) * $state->chunkGranularity
            );
            if ($state->chunkSize === 0) {
                $state->chunkSize = $state->chunkGranularity;
            }
        }
        $upload->setChunkSize($state->chunkSize);

        $statusHeader = $response->getHeaderLine('X-Goog-Upload-Status');
        if (empty($statusHeader)) {
            // Missing X-Goog-Upload-Status header on Start is a Category 1 transient error
            throw new ApiException(
                'Missing X-Goog-Upload-Status header in response to start command.',
                503,
                ApiStatus::UNAVAILABLE
            );
        }
        if ($statusHeader === 'final') {
            $this->finalResponse = $response;
            return self::PHASE_DONE;
        }
        return self::PHASE_TRANSMITTING;
    }

    private function phaseUploading(
        ResumableUploadState $state,
        ResumableUpload $upload,
        StreamInterface $dataStream,
        ?float $globalDeadlineMs = null
    ): string {
        $state->prepareBuffer($dataStream);

        $headers = [];
        $headers['X-Goog-Upload-Offset'] = (string) $state->committedOffset;
        $body = (string) $state->buffer;
        $chunkBytes = strlen($body);
        $chunkSizeMiB = $chunkBytes / 1048576.0;

        if ($state->isEof) {
            $phase = self::PHASE_FINALIZING;
            $headers['X-Goog-Upload-Command'] = $chunkBytes > 0 ? 'upload, finalize' : 'finalize';
        } else {
            $phase = self::PHASE_TRANSMITTING;
            $headers['X-Goog-Upload-Command'] = 'upload';
        }

        $now = $this->getMicrotime();
        $timeoutMillis = null;

        if ($state->isStallControlEnabled()) {
            $chunkTimeout = $state->calculateNextChunkTimeout($chunkSizeMiB);
            if ($globalDeadlineMs !== null) {
                $globalRemaining = ($globalDeadlineMs / self::MILLIS_PER_SECOND) - $now;
                $chunkTimeout = min($chunkTimeout, $globalRemaining);
            }
            $timeoutMillis = max(1, (int) round($chunkTimeout * self::MILLIS_PER_SECOND));
        }

        $response = $this->sendRequest(
            new Request('POST', (string) $state->uploadUrl, $headers, $body),
            $timeoutMillis
        );
        if ($response->getStatusCode() !== 200) {
            $this->handleErrorResponse($response);
        }

        if ($state->isStallControlEnabled()) {
            $completionTime = $this->getMicrotime();
            $elapsed = $completionTime - $now;
            $state->recordChunkTransfer(
                $chunkSizeMiB,
                $elapsed,
                $completionTime
            );
        }

        if ($state->progressCallback && $headers['X-Goog-Upload-Command'] !== 'finalize') {
            ($state->progressCallback)(
                $state->committedOffset + $chunkBytes,
                $upload
            );
        }

        $statusHeader = $response->getHeaderLine('X-Goog-Upload-Status');
        if (empty($statusHeader)) {
            // Category 2: Retriable With Modification
            // If this header is missing, transition to recovery even if status is 200.
            return self::PHASE_RECOVERY;
        }

        if ($statusHeader === 'final') {
            $this->finalResponse = $response;
            return self::PHASE_DONE;
        }

        $state->commitBuffer();
        return self::PHASE_TRANSMITTING;
    }

    private function phaseRecovery(
        ResumableUploadState $state,
        ResumableUpload $upload,
        StreamInterface $dataStream,
        ?float $globalDeadlineMs = null
    ): string {
        if (empty($state->uploadUrl)) {
            throw new ValidationException('Cannot recover resumable upload: uploadUrl is not set.');
        }

        $now = $this->getMicrotime();
        $timeoutMillis = null;

        if ($state->isStallControlEnabled()) {
            $stallTimeout = (float) $state->stallTimeout;
            if ($globalDeadlineMs !== null) {
                $remaining = ($globalDeadlineMs / self::MILLIS_PER_SECOND) - $now;
                $stallTimeout = min($stallTimeout, $remaining);
            }
            $timeoutMillis = max(1, (int) round($stallTimeout * self::MILLIS_PER_SECOND));
        }

        $headers = ['X-Goog-Upload-Command' => 'query'];
        $response = $this->sendRequest(
            new Request('POST', (string) $state->uploadUrl, $headers, ''),
            $timeoutMillis
        );
        $statusCode = $response->getStatusCode();
        if ($statusCode === 200) {
            $statusHeader = $response->getHeaderLine('X-Goog-Upload-Status');
            if (empty($statusHeader)) {
                // Category 3: For query command, missing status header is an unrecoverable error
                throw new ApiException(
                    'Missing X-Goog-Upload-Status header in recovery query response.',
                    $statusCode,
                    ApiStatus::DATA_LOSS
                );
            }

            $serverOffsetStr = $response->getHeaderLine('X-Goog-Upload-Size-Received');
            $serverOffset = !empty($serverOffsetStr) || $serverOffsetStr === '0'
                ? (int) $serverOffsetStr
                : $state->committedOffset;

            $state->reconcileRecoveryOffset($serverOffset, $dataStream, self::MAX_RECOVERY_ATTEMPTS);

            if ($statusHeader === 'final') {
                $this->finalResponse = $response;
                return self::PHASE_DONE;
            }

            if ($state->progressCallback) {
                ($state->progressCallback)($state->committedOffset, $upload);
            }

            return self::PHASE_TRANSMITTING;
        }
        $this->handleErrorResponse($response);
    }

    private function sendRequest(
        RequestInterface $request,
        ?int $timeoutMillis = null,
        ?RetrySettings $retrySettings = null
    ): ResponseInterface {
        $reqHeaders = $request->getHeaders();
        if ($authCallback = $this->credentialsWrapper->getAuthorizationHeaderCallback()) {
            $reqHeaders = array_merge($reqHeaders, $authCallback());
        }
        foreach ($reqHeaders as $k => $v) {
            $request = $request->withHeader($k, $v);
        }

        $callOptions = [];
        if ($timeoutMillis !== null && $timeoutMillis > 0) {
            $callOptions['timeout'] = $timeoutMillis / self::MILLIS_PER_SECOND;
        }

        if ($retrySettings !== null) {
            $callOptions['retrySettings'] = $retrySettings;
            $middleware = new RetryMiddleware(
                fn (Call $unusedCall, array $options) => Create::promiseFor(
                    $this->transport->sendRawRequest($request, $options)
                ),
                $retrySettings
            );
            $response = $middleware(
                new Call(''), // unused
                $callOptions
            );
        } else {
            $response = $this->transport->sendRawRequest($request, $callOptions);
        }

        if (is_object($response) && method_exists($response, 'wait')) {
            $response = $response->wait();
        }
        return $response;
    }

    private function checkDeadline(
        ResumableUploadState $state,
        ?float $globalDeadlineMs,
        ?\Throwable $previous = null
    ): void {
        $now = $this->getMicrotime();

        // 1. Check global deadline if set
        if ($globalDeadlineMs !== null && $now * self::MILLIS_PER_SECOND >= $globalDeadlineMs) {
            throw new ApiException(
                'Resumable upload total timeout exceeded.',
                Code::DEADLINE_EXCEEDED,
                ApiStatus::DEADLINE_EXCEEDED,
                $previous ? ['previous' => $previous] : []
            );
        }

        // 2. Check stall detection if stall control is active
        if ($state->isStallControlEnabled()) {
            $stallTimeout = $state->stallTimeout;

            // Check if accumulated positive lag exceeded the stall timeout clock
            if ($state->lag > 0 && $state->timeoutStarted !== null) {
                if ($now > $state->timeoutStarted + $stallTimeout) {
                    throw new ApiException(
                        'Upload stalled.',
                        Code::DEADLINE_EXCEEDED,
                        ApiStatus::DEADLINE_EXCEEDED,
                        $previous ? ['previous' => $previous] : []
                    );
                }
            }
        }
    }

    private function handleException(
        \Throwable $e,
        ResumableUploadState $state,
        ?float $globalDeadlineMs
    ): string {
        $this->checkDeadline($state, $globalDeadlineMs, $e);

        $code = (int) $e->getCode();
        $response = null;
        if ($e instanceof RequestException) {
            $response = method_exists($e, 'getResponse') ? $e->getResponse() : null;
            if ($response) {
                $code = $response->getStatusCode();
            }
        }

        // For transient HTTP errors, return the current phase unchanged so that the match loop
        // re-runs the phase and retries the request until the total deadline is exceeded.
        if (in_array($code, [408, 429, 500, 502, 503, 504])
            || ($e instanceof ApiException && $e->getStatus() === ApiStatus::UNAVAILABLE)
        ) {
            return $state->phase;
        }

        // For range mismatch or bad request errors during upload, transition to the
        // query/recovery phase to verify the server's received offset and resume
        // transmitting from there. Never loop back into recovery when already in
        // recovery or when a 308 carries a Location redirect header.
        $isRedirect308 = $code === 308 && $response !== null && $response->hasHeader('Location');
        if ($state->uploadUrl !== null
            && $state->phase !== self::PHASE_RECOVERY
            && !$isRedirect308
            && in_array($code, [308, 400, 412, 416])
        ) {
            return self::PHASE_RECOVERY;
        }

        // If request timed out during stall control, raise Upload stalled
        if ($state->isStallControlEnabled()
            && $e instanceof TransferException
            && in_array($code, [0, 408])
        ) {
            throw new ApiException(
                'Upload stalled.',
                Code::DEADLINE_EXCEEDED,
                ApiStatus::DEADLINE_EXCEEDED,
                ['previous' => $e]
            );
        }

        // If request timed out or connection was dropped during an active upload session,
        // transition to recovery to query server for committed bytes, provided uploadUrl is set
        if ($state->uploadUrl !== null
            && $e instanceof TransferException
            && in_array($code, [0, 408])
        ) {
            return self::PHASE_RECOVERY;
        }

        if ($e instanceof ApiException || $e instanceof ValidationException) {
            throw $e;
        }
        throw new ApiException(
            $e->getMessage(),
            $code,
            ApiStatus::INTERNAL,
            ['previous' => $e]
        );
    }

    private function handleErrorResponse(ResponseInterface $response): never
    {
        $statusCode = $response->getStatusCode();
        if (in_array($statusCode, [301, 302, 303, 307], true)
            || ($statusCode === 308 && $response->hasHeader('Location'))
        ) {
            throw new ApiException(
                sprintf('Unexpected redirect response (HTTP %d); automatic redirects are disabled.', $statusCode),
                ApiStatus::UNRECOGNIZED_CODE,
                ApiStatus::UNRECOGNIZED_STATUS
            );
        }

        $body = (string) $response->getBody();

        if ($response->getHeaderLine('X-Goog-Upload-Status') === 'final') {
            throw new ApiException(
                $body ?: 'Upload rejected by server',
                $statusCode,
                ApiStatus::INVALID_ARGUMENT
            );
        }

        throw new ApiException(
            "HTTP error {$statusCode}: {$body}",
            $statusCode,
            ApiStatus::statusFromRpcCode(ApiStatus::rpcCodeFromHttpStatusCode($statusCode))
        );
    }

    private function validateUploadUrl(UriInterface $expectedUri, string $uploadUrl): string
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $uploadUrl) !== 0) {
            throw new ApiException(
                'Upload URL must not contain control characters.',
                Code::INTERNAL,
                ApiStatus::INTERNAL
            );
        }

        if (preg_match('/\Ahttps?:\/\//i', $uploadUrl) !== 1) {
            throw new ApiException(
                'Upload URL must include a valid HTTP(S) scheme and host.',
                Code::INTERNAL,
                ApiStatus::INTERNAL
            );
        }

        try {
            $parsedUploadUri = new Uri($uploadUrl);
        } catch (\InvalidArgumentException) {
            throw new ApiException(
                'Upload URL is not a valid URI.',
                Code::INTERNAL,
                ApiStatus::INTERNAL
            );
        }

        if (!in_array($parsedUploadUri->getScheme(), ['http', 'https'], true)
            || $parsedUploadUri->getHost() === ''
        ) {
            throw new ApiException(
                'Upload URL must include a valid HTTP(S) scheme and host.',
                Code::INTERNAL,
                ApiStatus::INTERNAL
            );
        }

        $canonicalExpected = new Uri((string) $expectedUri);
        if ($parsedUploadUri->getScheme() !== $canonicalExpected->getScheme()
            || $parsedUploadUri->getHost() !== $canonicalExpected->getHost()
            || $parsedUploadUri->getPort() !== $canonicalExpected->getPort()
        ) {
            $expectedOrigin = $canonicalExpected->getScheme() . '://' . $canonicalExpected->getHost();
            if ($canonicalExpected->getPort() !== null) {
                $expectedOrigin .= ':' . $canonicalExpected->getPort();
            }

            throw new ApiException(
                sprintf('Upload URL origin does not match the configured endpoint origin (%s).', $expectedOrigin),
                Code::INTERNAL,
                ApiStatus::INTERNAL
            );
        }

        if ($parsedUploadUri->getUserInfo() !== $canonicalExpected->getUserInfo()) {
            throw new ApiException(
                'Upload URL userinfo does not match the configured endpoint.',
                Code::INTERNAL,
                ApiStatus::INTERNAL
            );
        }

        return (string) $parsedUploadUri;
    }
}

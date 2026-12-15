<?php
/**
 * Copyright 2016 Google Inc. All Rights Reserved.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *      http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Google\Cloud\Core\Upload;

use Google\Cloud\Core\Exception\GoogleException;
use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\Core\JsonTrait;
use Google\Cloud\Core\RequestWrapper;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\LimitStream;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Uri;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

/**
 * Resumable upload implementation.
 */
class ResumableUploader extends AbstractUploader
{
    use JsonTrait;

    /**
     * @var callable
     */
    private $uploadProgressCallback;

    /**
     * @var int
     */
    protected $rangeStart = 0;

    /**
     * @var string
     */
    protected $resumeUri;

    /**
     * Classes extending ResumableUploader may provide request headers to be
     * included in {@see \Google\Cloud\Core\Upload\ResumableUploader::upload()}
     * and {@see \Google\Cloud\Core\Upload\ResumableUploader::createResumeUri{}}.
     *
     * @var array
     */
    protected $headers = [];

    /**
     * @param RequestWrapper $requestWrapper
     * @param string|resource|StreamInterface $data
     * @param string $uri
     * @param array $options [optional] {
     *     Optional configuration.
     *
     *     @type array $metadata Metadata on the resource.
     *     @type callable $uploadProgressCallback The given callable
     *           function/method will be called after each successfully uploaded
     *           chunk. The callable function/method will receive the number of
     *           uploaded bytes after each uploaded chunk as a parameter to this
     *           callable. It's useful if you want to create a progress bar when
     *           using resumable upload type together with $chunkSize parameter.
     *           If $chunkSize is not set the callable function/method will be
     *           called only once after the successful file upload.
     *     @type int $chunkSize Size of the chunks to send incrementally during
     *           a resumable upload. Must be in multiples of 262144 bytes.
     *     @type array $restOptions HTTP client specific configuration options.
     *     @type int $retries Number of retries for a failed request.
     *           **Defaults to** `3`.
     *     @type string $contentType Content type of the resource.
     * }
     */
    public function __construct(
        RequestWrapper $requestWrapper,
        $data,
        $uri,
        array $options = []
    ) {
        parent::__construct($requestWrapper, $data, $uri, $options);

        // Set uploadProgressCallback if it's passed as an option.
        if (isset($options['uploadProgressCallback']) && is_callable($options['uploadProgressCallback'])) {
            $this->uploadProgressCallback = $options['uploadProgressCallback'];
        } elseif (isset($options['uploadProgressCallback'])) {
            throw new \InvalidArgumentException('$options.uploadProgressCallback must be a callable.');
        }
    }

    /**
     * Gets the resume URI.
     *
     * @return string
     */
    public function getResumeUri()
    {
        if (!$this->resumeUri) {
            return $this->createResumeUri();
        }

        return $this->resumeUri;
    }

    /**
     * Resumes a download using the provided URI.
     *
     * @param string|UriInterface $resumeUri
     * @return array
     * @throws GoogleException
     * @throws \InvalidArgumentException When the resume URI or configured upload
     *         endpoint is invalid or their origins do not match.
     */
    public function resume($resumeUri)
    {
        if (!$this->data->isSeekable()) {
            throw new GoogleException('Cannot resume upload on a stream which cannot be seeked.');
        }

        $this->resumeUri = $this->validateResumeUri($resumeUri);
        $response = $this->getStatusResponse();

        if ($response->getBody()->getSize() > 0) {
            return $this->decodeResponse($response);
        }

        $this->rangeStart = $this->getRangeStart($response->getHeaderLine('Range'));

        return $this->upload();
    }

    /**
     * Triggers the upload process.
     *
     * Errors are of form [`google.rpc.Status`](https://cloud.google.com/apis/design/errors#error_model),
     * and may be obtained via {@see \Google\Cloud\Core\Exception\ServiceException::getMetadata()}.
     *
     * @return array
     * @throws ServiceException
     */
    public function upload()
    {
        $rangeStart = $this->rangeStart;
        $response = null;
        $resumeUri = $this->getResumeUri();
        $size = $this->data->getSize() ?: '*';

        do {
            $data = new LimitStream(
                $this->data,
                $this->chunkSize ?: - 1,
                $rangeStart
            );

            $currStreamLimitSize = $data->getSize();

            $rangeEnd = $rangeStart + ($currStreamLimitSize - 1);

            $headers = $this->headers + [
                'Content-Length' => (string) $currStreamLimitSize,
                'Content-Type' => $this->contentType,
                'Content-Range' => "bytes $rangeStart-$rangeEnd/$size",
            ];

            $customHeaders = $this->requestOptions['restOptions']['headers'] ?? [];

            // Check if this chunk is the final one
            $isFinalChunk = ($size !== '*' && (int) ($rangeEnd + 1) === (int) $size);
            if (!$isFinalChunk) {
                unset($customHeaders['X-Goog-Hash']);
            }

            $headers = array_merge($headers, $customHeaders);

            $request = new Request(
                'PUT',
                $resumeUri,
                $headers,
                $data
            );

            try {
                $response = $this->requestWrapper->send($request, $this->requestOptions);
            } catch (GoogleException $ex) {
                throw new ServiceException(
                    'Upload failed. Please use getResumeUri() to retrieve the URI to resume your upload.',
                    $ex->getCode(),
                    null,
                    json_decode($ex->getMessage(), true) ?: []
                );
            }

            if ($response->getStatusCode() === 308) {
                $rangeStart = $this->getNextRangeStartFromIncompleteResponse(
                    $response,
                    $rangeStart,
                    $size,
                    $isFinalChunk,
                    $currStreamLimitSize
                );
            }

            if (is_callable($this->uploadProgressCallback)) {
                call_user_func($this->uploadProgressCallback, $currStreamLimitSize);
            }
        } while ($response->getStatusCode() === 308);

        return $this->decodeResponse($response);
    }

    /**
     * Currently only the MultiPartUploader supports async.
     *
     * Any calls to this will throw a generic Google Exception.
     *
     * @return PromiseInterface
     * @throws GoogleException
     * @experimental The experimental flag means that while we believe this method
     *      or class is ready for use, it may change before release in backwards-
     *      incompatible ways. Please use with caution, and test thoroughly when
     *      upgrading.
     */
    public function uploadAsync()
    {
        throw new GoogleException('Currently only the MultiPartUploader supports async.');
    }

    /**
     * Fetch and decode the response body
     *
     * @param ResponseInterface $response
     * @return array
     */
    protected function decodeResponse(ResponseInterface $response)
    {
        return $this->jsonDecode($response->getBody(), true);
    }

    /**
     * Creates the resume URI.
     *
     * @return string
     */
    protected function createResumeUri()
    {
        $headers = $this->headers + [
            'X-Upload-Content-Type' => $this->contentType,
            'X-Upload-Content-Length' => (string) $this->data->getSize(),
            'Content-Type' => 'application/json'
        ];

        $body = $this->jsonEncode($this->metadata);

        $request = new Request(
            'POST',
            $this->uri,
            $headers,
            $body
        );

        $response = $this->requestWrapper->send($request, $this->requestOptions);

        return $this->resumeUri = $this->validateResponseLocation($response);
    }

    /**
     * Gets the status of the upload.
     *
     * @return ResponseInterface
     */
    protected function getStatusResponse()
    {
        $request = new Request(
            'PUT',
            $this->resumeUri,
            ['Content-Range' => 'bytes */' . $this->data->getSize()]
        );

        $response = $this->requestWrapper->send($request, $this->requestOptions);
        if ($response->getStatusCode() === 308) {
            $this->validateResponseLocation($response, false);
        }

        return $response;
    }

    /**
     * Gets the starting range for the upload.
     *
     * @param string $rangeHeader
     * @return int
     */
    protected function getRangeStart($rangeHeader)
    {
        if (!$rangeHeader) {
            // assume no bytes are uploaded if no range header is present
            return 0;
        }

        return (int) explode('-', $rangeHeader)[1] + 1;
    }

    /**
     * Validate a Location header returned by the upload endpoint without
     * exposing raw URI values in exception messages.
     *
     * @param ResponseInterface $response
     * @param bool $required Whether the Location header must be present.
     * @return string|null
     * @throws ServiceException
     */
    protected function validateResponseLocation(ResponseInterface $response, bool $required = true): ?string
    {
        $location = $response->getHeaderLine('Location');
        if ($location === '' && !$required) {
            return null;
        }

        try {
            return $this->validateResumeUri($location);
        } catch (\InvalidArgumentException $ex) {
            throw new ServiceException($ex->getMessage(), (int) $response->getStatusCode());
        }
    }

    /**
     * Validate an HTTP 308 Resume Incomplete response and return the next byte
     * offset to send.
     *
     * @param ResponseInterface $response
     * @param int $currentRangeStart
     * @param int|string $totalSize
     * @param bool $isFinalChunk
     * @param int|null $chunkLength
     * @return int
     * @throws ServiceException
     */
    protected function getNextRangeStartFromIncompleteResponse(
        ResponseInterface $response,
        int $currentRangeStart,
        int|string $totalSize,
        bool $isFinalChunk,
        ?int $chunkLength
    ): int {
        $this->validateResponseLocation($response, false);

        if ($isFinalChunk || $chunkLength === 0) {
            throw new ServiceException(
                'Resumable upload returned HTTP 308 for a finalizing request.',
                308
            );
        }

        $rangeHeader = trim($response->getHeaderLine('Range'));
        if ($rangeHeader === '') {
            throw new ServiceException(
                'Resumable upload returned HTTP 308 without a Range header.',
                308
            );
        }

        if (preg_match('/\Abytes[= ](\d+)-(\d+)(?:\/\d+)?\z/i', $rangeHeader, $matches) !== 1) {
            throw new ServiceException(
                'Resumable upload returned HTTP 308 with an invalid Range header.',
                308
            );
        }

        $rangeStart = filter_var($matches[1], FILTER_VALIDATE_INT);
        $rangeEnd = filter_var($matches[2], FILTER_VALIDATE_INT);
        if ($rangeStart === false || $rangeEnd === false || $rangeEnd < $rangeStart || $rangeEnd === PHP_INT_MAX) {
            throw new ServiceException(
                'Resumable upload returned HTTP 308 with an invalid Range header.',
                308
            );
        }

        $nextRangeStart = $rangeEnd + 1;
        if ($nextRangeStart <= $currentRangeStart) {
            throw new ServiceException(
                'Resumable upload returned HTTP 308 without advancing byte offset.',
                308
            );
        }

        if (($totalSize !== '*' && $nextRangeStart >= (int) $totalSize)
            || ($chunkLength !== null && $nextRangeStart - $currentRangeStart > $chunkLength)
        ) {
            throw new ServiceException(
                'Resumable upload returned HTTP 308 with an out-of-range byte offset.',
                308
            );
        }

        return $nextRangeStart;
    }

    /**
     * Validates that the provided resume URI matches the configured upload
     * endpoint's scheme, host, port, and userinfo, and returns its canonical
     * string representation.
     *
     * @param string|UriInterface $resumeUri
     * @return string
     * @throws \InvalidArgumentException
     */
    private function validateResumeUri($resumeUri): string
    {
        $expectedUri = $this->parseEndpointUri($this->uri, 'Configured upload endpoint');
        $parsedResumeUri = $this->parseEndpointUri($resumeUri, 'Resume URI');

        if ($parsedResumeUri->getScheme() !== $expectedUri->getScheme()
            || $parsedResumeUri->getHost() !== $expectedUri->getHost()
            || $parsedResumeUri->getPort() !== $expectedUri->getPort()
            || $parsedResumeUri->getUserInfo() !== $expectedUri->getUserInfo()
        ) {
            $expectedOrigin = $expectedUri->getScheme() . '://' . $expectedUri->getHost();
            if ($expectedUri->getPort() !== null) {
                $expectedOrigin .= ':' . $expectedUri->getPort();
            }

            throw new \InvalidArgumentException(sprintf(
                'Resume URI origin does not match the configured upload endpoint origin (%s).',
                $expectedOrigin
            ));
        }

        return (string) $parsedResumeUri;
    }

    /**
     * Parses and validates an HTTP(S) URI without leaking raw URI values in
     * exception messages.
     *
     * @param mixed $uri
     * @param string $label
     * @return Uri
     * @throws \InvalidArgumentException
     */
    private function parseEndpointUri($uri, string $label): Uri
    {
        $uriString = (is_string($uri) || $uri instanceof UriInterface) ? (string) $uri : '';
        $invalidUriMsg = sprintf('%s must be a valid HTTP(S) URI.', $label);
        if ($uriString === '' || preg_match('/[\x00-\x1F\x7F]/', $uriString) !== 0) {
            throw new \InvalidArgumentException($invalidUriMsg);
        }

        try {
            $parsedUri = new Uri($uriString);
        } catch (\InvalidArgumentException) {
            // Intentionally drop Guzzle's MalformedUriException to avoid leaking raw URIs/tokens via $previous.
            throw new \InvalidArgumentException($invalidUriMsg);
        }

        if (!in_array($parsedUri->getScheme(), ['http', 'https'], true) || $parsedUri->getHost() === '') {
            throw new \InvalidArgumentException($invalidUriMsg);
        }

        return $parsedUri;
    }
}

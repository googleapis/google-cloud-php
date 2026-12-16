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

namespace Google\Cloud\Core\Upload;

use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\Core\RequestWrapper;
use GuzzleHttp\Psr7\Request;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

/**
 * Upload data to Cloud Storage using a Signed URL
 */
class SignedUrlUploader extends ResumableUploader
{
    /**
     * Additional signed HTTP headers sent only on the initial session-start
     * POST request.
     *
     * @var array
     */
    private array $startHeaders = [];

    /**
     * @param RequestWrapper $requestWrapper
     * @param string|resource|StreamInterface $data
     * @param string|UriInterface $uri
     * @param array $options [optional] {
     *     Optional configuration.
     *
     *     @type array $metadata Metadata on the resource.
     *     @type int $chunkSize Size of the chunks to send incrementally during
     *           a resumable upload. Must be in multiples of 262144 bytes.
     *     @type array $restOptions HTTP client specific configuration options.
     *     @type float $requestTimeout Seconds to wait before timing out the
     *           request. **Defaults to** `0`.
     *     @type int $retries Number of retries for a failed request.
     *           **Defaults to** `3`.
     *     @type string $contentType Content type of the resource.
     *     @type string $origin If the target has Cross-Origin Resource Sharing
     *           enabled, the value of the Origin header to be used in upload
     *           requests.
     *     @type array $headers Additional signed HTTP headers to include on
     *           the initial session-start `POST` request.
     * }
     * @throws \InvalidArgumentException When `$options.headers` is not an array.
     */
    public function __construct(
        RequestWrapper $requestWrapper,
        $data,
        $uri,
        array $options = []
    ) {
        if (isset($options['origin'])) {
            $this->headers['Origin'] = $options['origin'];
            unset($options['origin']);
        }

        if (isset($options['headers'])) {
            if (!is_array($options['headers'])) {
                throw new \InvalidArgumentException('$options.headers must be an array.');
            }
            $this->startHeaders = $options['headers'];
            unset($options['headers']);
        }

        parent::__construct($requestWrapper, $data, $uri, $options);

        // Signed URLs are pre-authorized via their query-string signature and
        // must not attach ambient OAuth bearer tokens, quota project headers,
        // or follow HTTP 3xx redirects.
        $this->requestOptions['shouldSignRequest'] = false;
        $this->requestOptions['allowRedirects'] = false;
    }

    /**
     * Creates the resume URI.
     *
     * @return string
     * @throws ServiceException When the session-start HTTP request fails, or
     *         when the response Location header is missing, invalid, or does
     *         not match the configured upload endpoint origin.
     */
    protected function createResumeUri()
    {
        $headers = $this->headers + [
            'Content-Type' => $this->contentType,
            'Content-Length' => '0',
            'x-goog-resumable' => 'start',
        ];

        $request = new Request(
            'POST',
            $this->uri,
            $headers
        );

        foreach ($this->startHeaders as $name => $value) {
            $headerName = trim((string) $name);
            $lowerName = strtolower($headerName);
            if (in_array($lowerName, ['content-length', 'content-type', 'host', 'x-goog-resumable'], true)
                || ($lowerName === 'origin' && isset($this->headers['Origin']))
            ) {
                continue;
            }
            if (is_array($value)) {
                $value = implode(', ', array_map(static fn ($v) => trim((string) $v), $value));
            } else {
                $value = (string) $value;
            }
            $request = $request->withHeader($headerName, $value);
        }

        $response = $this->requestWrapper->send($request, $this->requestOptions);

        return $this->resumeUri = $this->validateResponseLocation($response);
    }

    /**
     * Decode the response body
     *
     * @param ResponseInterface $response
     * @return StreamInterface
     */
    protected function decodeResponse(ResponseInterface $response)
    {
        return $response->getBody();
    }
}

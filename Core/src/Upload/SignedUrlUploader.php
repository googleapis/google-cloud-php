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
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

/**
 * Upload data to Cloud Storage using a Signed URL.
 *
 * Requests are authorized only by the signature of the URL: the credentials
 * and quota project of the client are not sent, and redirects are never
 * followed. Pass the same `contentType` and `headers` the URL was signed with;
 * a signed `contentMd5` is passed as `headers['Content-MD5']`.
 */
class SignedUrlUploader extends ResumableUploader
{
    /**
     * Headers that are always set by the uploader on the session-start
     * request and therefore never taken from `$options.headers`.
     */
    private const TRANSPORT_HEADERS = ['content-length', 'host', 'x-goog-resumable'];

    /**
     * Additional signed HTTP headers sent only on the initial session-start
     * POST request.
     *
     * @var array
     */
    private array $startHeaders = [];

    /**
     * Whether the caller provided a content type.
     */
    private bool $hasContentType = false;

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
     *           Redirects are always disabled for signed URL uploads, even
     *           when `allow_redirects` is set.
     *     @type float $requestTimeout Seconds to wait before timing out the
     *           request. **Defaults to** `0`.
     *     @type int $retries Number of retries for a failed request.
     *           **Defaults to** `3`.
     *     @type string $contentType Content type of the resource. If the URL
     *           was signed with a content type, pass the same value.
     *           **Defaults to** `application/octet-stream`. For a V2 signed
     *           URL (or any URL without `X-Goog-SignedHeaders`) the default
     *           is not sent on the session-start request, because a V2
     *           signature covers the `Content-Type` header; the object is
     *           then created without a content type.
     *     @type string $origin If the target has Cross-Origin Resource Sharing
     *           enabled, the value of the Origin header to be used in upload
     *           requests.
     *     @type array $headers Additional signed HTTP headers to include on
     *           the initial session-start `POST` request (values are
     *           trimmed; arrays are joined with `, `). Because they are part
     *           of the signature, they take precedence over the `contentType`
     *           and `origin` options on that request. `Content-Length`, `Host` and
     *           `x-goog-resumable` are always set by the uploader and are
     *           ignored here.
     * }
     * @throws InvalidArgumentException When `$options.headers` is not an array.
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
                throw new InvalidArgumentException('$options.headers must be an array.');
            }
            $this->startHeaders = $options['headers'];
            unset($options['headers']);
        }

        $this->hasContentType = isset($options['contentType']);

        parent::__construct($requestWrapper, $data, $uri, $options);

        // Signed URLs are pre-authorized via their query-string signature and
        // must not attach ambient OAuth bearer tokens, quota project headers,
        // or follow HTTP 3xx redirects.
        $this->requestOptions['shouldSignRequest'] = false;
        $this->requestOptions['disableRedirects'] = true;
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
            'Content-Length' => '0',
            'x-goog-resumable' => 'start',
        ];

        // A V2 signature covers the Content-Type of the request and the URL
        // does not reveal the signed value, so only a content type provided by
        // the caller is sent. V4 URLs list their signed headers and ignore
        // unsigned ones, so the default is safe to send.
        if ($this->hasContentType || $this->declaresSignedHeaders()) {
            $headers += ['Content-Type' => $this->contentType];
        }

        $request = new Request(
            'POST',
            $this->uri,
            $headers
        );

        foreach ($this->startHeaders as $name => $value) {
            $headerName = trim((string) $name);
            if (in_array(strtolower($headerName), self::TRANSPORT_HEADERS, true)) {
                continue;
            }
            if (is_array($value)) {
                $value = implode(', ', array_map(static fn ($v) => trim((string) $v), $value));
            } else {
                $value = trim((string) $value);
            }
            $request = $request->withHeader($headerName, $value);
        }

        $response = $this->requestWrapper->send($request, $this->requestOptions);

        return $this->resumeUri = $this->validateResponseLocation($response);
    }

    /**
     * Whether the signed URL lists its signed headers (V4 signed URLs do).
     *
     * @return bool
     */
    private function declaresSignedHeaders(): bool
    {
        parse_str((string) parse_url((string) $this->uri, PHP_URL_QUERY), $query);

        return isset(array_change_key_case($query)['x-goog-signedheaders']);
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

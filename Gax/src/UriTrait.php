<?php
/*
 * Copyright 2018 Google LLC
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

use GuzzleHttp\Psr7\Query;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\Utils;
use Psr\Http\Message\UriInterface;

/**
 * Provides a light wrapper around often used URI related functions.
 *
 * @internal
 */
trait UriTrait
{
    /**
     * @param string|UriInterface $uri
     * @param array $query
     * @return UriInterface
     */
    public function buildUriWithQuery($uri, array $query)
    {
        $query = array_filter($query, function ($v) {
            return $v !== null;
        });

        // Casts bools to their string representation
        foreach ($query as $k => &$v) {
            if (is_bool($v)) {
                $v = $v ? 'true' : 'false';
            }
        }

        return Utils::uriFor($uri)
            ->withQuery(
                Query::build($query)
            );
    }

    /**
     * Validates that a URI is a valid HTTP(S) URI matching the expected URI's
     * scheme, host, port, and userinfo, and returns its canonical string
     * representation without including raw URI values in exception messages.
     *
     * @param string|UriInterface $expectedUri
     * @param mixed $candidateUri
     * @param string $label Label used in exception messages for the candidate URI.
     * @param string $expectedLabel Label used in exception messages for the expected URI.
     * @param bool $upgradeHttpToHttps Whether to upgrade an `http://` candidate URI to
     *        `https://` when the expected URI uses `https`.
     * @return string
     * @throws \InvalidArgumentException
     */
    protected function validateSameOriginUri(
        mixed $expectedUri,
        mixed $candidateUri,
        string $label = 'URI',
        string $expectedLabel = 'Configured endpoint',
        bool $upgradeHttpToHttps = false
    ): string {
        $parsedExpected = $this->parseHttpUri($expectedUri, $expectedLabel);

        if ($upgradeHttpToHttps
            && $parsedExpected->getScheme() === 'https'
            && (is_string($candidateUri) || $candidateUri instanceof UriInterface)
        ) {
            $candidateString = (string) $candidateUri;
            if (stripos($candidateString, 'http://') === 0) {
                $candidateUri = 'https://' . substr($candidateString, 7);
            }
        }

        $parsedCandidate = $this->parseHttpUri($candidateUri, $label);

        if ($parsedCandidate->getScheme() !== $parsedExpected->getScheme()
            || $parsedCandidate->getHost() !== $parsedExpected->getHost()
            || $parsedCandidate->getPort() !== $parsedExpected->getPort()
            || $parsedCandidate->getUserInfo() !== $parsedExpected->getUserInfo()
        ) {
            $expectedOrigin = $parsedExpected->getScheme() . '://' . $parsedExpected->getHost();
            if ($parsedExpected->getPort() !== null) {
                $expectedOrigin .= ':' . $parsedExpected->getPort();
            }

            throw new \InvalidArgumentException(sprintf(
                '%s origin does not match the %s origin (%s).',
                $label,
                strtolower($expectedLabel),
                $expectedOrigin
            ));
        }

        return (string) $parsedCandidate;
    }

    /**
     * Parses and validates an HTTP(S) URI without including raw URI values in
     * exception messages.
     *
     * @param mixed $uri
     * @param string $label
     * @return Uri
     * @throws \InvalidArgumentException
     */
    private function parseHttpUri(mixed $uri, string $label): Uri
    {
        $uriString = (is_string($uri) || $uri instanceof UriInterface) ? (string) $uri : '';
        $invalidUriMsg = sprintf('%s must be a valid HTTP(S) URI.', $label);
        if ($uriString === '' || preg_match('/[\x00-\x1F\x7F]/', $uriString) !== 0) {
            throw new \InvalidArgumentException($invalidUriMsg);
        }

        try {
            $parsedUri = new Uri($uriString);
        } catch (\InvalidArgumentException) {
            // Intentionally drop Guzzle's MalformedUriException to avoid exposing raw URIs/tokens via $previous.
            throw new \InvalidArgumentException($invalidUriMsg);
        }

        if (!in_array($parsedUri->getScheme(), ['http', 'https'], true) || $parsedUri->getHost() === '') {
            throw new \InvalidArgumentException($invalidUriMsg);
        }

        return $parsedUri;
    }
}

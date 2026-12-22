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

namespace Google\Cloud\Dev;

use DateTime;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Response;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Manages GitHub API calls for Subtree Split releases.
 *
 * @internal
 */
class GitHub
{
    const GITHUB_REPO_ENDPOINT = 'https://api.github.com/repos/%s';
    const GITHUB_RELEASE_ENDPOINT = self::GITHUB_REPO_ENDPOINT . '/releases/tags/%s';
    const GITHUB_RELEASE_CREATE_ENDPOINT = self::GITHUB_REPO_ENDPOINT . '/releases';
    const GITHUB_RELEASE_UPDATE_ENDPOINT = self::GITHUB_REPO_ENDPOINT . '/releases/%s';
    const GITHUB_RELEASE_GET_ENDPOINT = self::GITHUB_REPO_ENDPOINT . '/releases/tags/%s';
    const GITHUB_WEBHOOK_CREATE_ENDPOINT = self::GITHUB_REPO_ENDPOINT . '/hooks';
    const GITHUB_WEBHOOKS_LIST_ENDPOINT = self::GITHUB_REPO_ENDPOINT . '/hooks';
    const GITHUB_WEBHOOK_UPDATE_ENDPOINT = self::GITHUB_REPO_ENDPOINT . '/hooks/%s';
    const GITHUB_CHECK_RUNS_ENDPOINT = self::GITHUB_REPO_ENDPOINT . '/commits/%s/check-runs';
    private const FAILED_CHECK_CONCLUSIONS = ['failure', 'timed_out', 'cancelled', 'action_required'];
    private const GITHUB_TEAMS_ENDPOINT = self::GITHUB_REPO_ENDPOINT . '/teams';
    private const GITHUB_TEAMS_ADD_ENDPOINT = 'https://api.github.com/orgs/%s/teams/%s/repos/%s';

    /**
     * @var array[]
     */
    private $targetInfoCache = [];

    public function __construct(
        private RunShell $shell,
        private Client $client,
        public string $token,
        private ?OutputInterface $output = null
    ) {
        $this->shell = $shell;
        $this->client = $client;
        $this->token = $token;
    }

    /**
     * Get the default branch of a repository
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @return string|null
     */
    public function getDefaultBranch($target)
    {
        return $this->getRepoDetails($target)['default_branch'] ?? null;
    }

    /**
     * Check if the repository is empty.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @return bool|null
     */
    public function isTargetEmpty($target)
    {
        $res = $this->getRepoDetails($target);

        return is_null($res) ? null : $res['size'] === 0;
    }

    /**
     * Check if a given tag exists on a given GitHub repository.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @param string $tagName The tag to check.
     * @return bool|null
     */
    public function doesTagExist($target, $tagName)
    {
        try {
            $res = $this->client->get(sprintf(
                self::GITHUB_RELEASE_ENDPOINT,
                $this->cleanTarget($target), $tagName
            ), [
                'auth' => ['', $this->token]
            ]);

            return ($res->getStatusCode() === 200);
        } catch (\Exception $e) {
            $response = method_exists($e, 'getResponse') ? $e->getResponse() : null;
            if ($e->getCode() === 404 || $response?->getStatusCode() === 404) {
                return false;
            }
            $this->logException($e);
            return null;
        }
    }

    /**
     * Create a tag on the given GitHub repository and sends a request to verify.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @param string $tagName The name of the tag to create.
     * @param string $display The tag display name.
     * @param string $notes The tag release notes.
     * @return bool True if successful, false if failed.
     */
    public function createRelease($target, $tagName, $display, $notes)
    {
        $requestBody = [
            'tag_name' => $tagName,
            'name' => $display,
            'body' => $notes
        ];

        try {
            $res = $this->client->post(sprintf(
                self::GITHUB_RELEASE_CREATE_ENDPOINT,
                $this->cleanTarget($target)
            ), [
                'json' => $requestBody,
                'auth' => ['', $this->token]
            ]);

            return $res->getStatusCode() === 201;
        } catch (\Exception $e) {
            $this->logException($e);
            return false;
        }
    }

    /**
     * Create a tag on the given GitHub repository and sends a request to verify.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @param string $tagName The name of the tag to create.
     * @param string $notes The tag release notes.
     * @return bool True if successful, false if failed.
     */
    public function updateReleaseNotes($target, $tagName, $notes)
    {
        $requestBody = [
            'body' => $notes
        ];

        $res = $this->client->get(sprintf(
            self::GITHUB_RELEASE_GET_ENDPOINT,
            $this->cleanTarget($target),
            $tagName
        ), [
            'auth' => ['', $this->token]
        ]);

        if ($release = json_decode((string) $res->getBody(), true)) {
            $tagId = $release['id'];
        } else {
            throw new \LogicException('Tag ID not found!');
        }

        try {
            $res = $this->client->post(sprintf(
                self::GITHUB_RELEASE_UPDATE_ENDPOINT,
                $this->cleanTarget($target),
                $tagId
            ), [
                'json' => $requestBody,
                'auth' => ['', $this->token]
            ]);

            return in_array($res->getStatusCode(), [200, 201], true);
        } catch (\Exception $e) {
            $this->logException($e);
            return false;
        }
    }

    /**
     * Get the changelog from a release. False if the release doesn't exist.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @param string $tagName The name of the tag to fetch from.
     * @return string|null|false
     */
    public function getChangelog($target, $tagName): string|null|false
    {
        $release = $this->getRelease($target, $tagName);
        if (!is_array($release)) {
            return $release;
        }

        return $release['body'] ?? null;
    }

    /**
     * Get release details for a tag. False if the release doesn't exist.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @param string $tagName The name of the tag to fetch from.
     * @return array|null|false
     */
    public function getRelease($target, $tagName): array|null|false
    {
        try {
            $res = $this->client->get(sprintf(
                self::GITHUB_RELEASE_ENDPOINT,
                $target,
                $tagName
            ), [
                'auth' => ['', $this->token]
            ]);

            return json_decode((string) $res->getBody(), true);
        } catch (RequestException $e) {
            $this->logException($e);
            // Guzzle 7 carries the response on RequestException, Guzzle 8 only
            // on its ResponseException subclass, hence the method_exists() check.
            $response = method_exists($e, 'getResponse') ? $e->getResponse() : null;
            return $response?->getStatusCode() === 404 ? false : null;
        }
    }

    /**
     * Push a given commit ref to GitHub.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @param string $ref The commit reference.
     * @param string $targetBranch The remote branch to push to. **Defaults to**
     *        `main`.
     * @param bool $initialCommit If true, attempt to create target branch.
     *        **Defaults to** `false`.
     * @return array A list containing [(bool) $success, (string) $output].
     */
    public function push($target, $ref, $targetBranch = 'main', $initialCommit = false)
    {
        $targetRef = $initialCommit
            ? 'refs/heads/' . $targetBranch
            : $targetBranch;

        $cmd = [
            'git push -q',
            sprintf('https://%s@github.com/%s', $this->token, $target),
            sprintf('%s:%s', $ref, $targetRef)
        ];

        if (!$initialCommit) {
            $cmd[] = '--force';
        }

        return $this->shell->execute(implode(' ' , $cmd));
    }

    /**
     * Get repository details from the GitHub API.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     *
     * @return array|null
     */
    public function getRepoDetails($target)
    {
        try {
            if (isset($this->targetInfoCache[$target])) {
                $res = $this->targetInfoCache[$target];
            } else {
                $res = $this->client->get(sprintf(
                    self::GITHUB_REPO_ENDPOINT,
                    $this->cleanTarget($target)
                ), [
                    'auth' => ['', $this->token]
                ]);

                $this->targetInfoCache[$target] = $res;
            }

            return json_decode((string) $res->getBody(), true);
        } catch (\Exception $e) {
            if ($e->getCode() !== 404) {
                $this->logException($e);
            }
            return null;
        }
    }

    public function getTeams(string $repoName)
    {
        try {
            // get team fields
            $res = $this->client->get(sprintf(
                self::GITHUB_TEAMS_ENDPOINT,
                $this->cleanTarget($repoName)
            ), [
                'auth' => ['', $this->token]
            ]);

            return json_decode((string) $res->getBody(), true);
        } catch (\Exception $e) {
            $this->logException($e);
            return null;
        }
    }

    /**
     * Get release details from the GitHub API.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     *
     * @return array|null
     */
    public function getReleases($target, ?DateTime $fromDate = null): ?array
    {
        try {
            $res = $this->client->get(sprintf(
                self::GITHUB_RELEASE_CREATE_ENDPOINT,
                $this->cleanTarget($target)
            ), [
                'auth' => ['', $this->token]
            ]);
        } catch (\Exception $e) {
            $this->logException($e);
            return null;
        }

        $releases = json_decode((string) $res->getBody(), true);

        if (null === $fromDate) {
            return $releases;
        }

        foreach ($releases as $i => $release) {
            $releaseDate = new \DateTime($release['published_at']);
            if ($releaseDate < $fromDate) {
                return array_slice($releases, 0, $i);
            }
        }

        return $releases;
    }

    /**
     * Get check runs for a commit ref or tag from the GitHub API, sorted by name.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @param string $ref The commit SHA, branch, or tag name.
     * @return array|null
     */
    public function getCheckRuns(string $target, string $ref): ?array
    {
        try {
            $res = $this->client->get(sprintf(
                self::GITHUB_CHECK_RUNS_ENDPOINT,
                $this->cleanTarget($target),
                $ref
            ), [
                'auth' => ['', $this->token],
                'query' => [
                    'filter' => 'latest',
                    'per_page' => 100,
                ],
            ]);

            $body = json_decode((string) $res->getBody(), true);
            $checkRuns = $body['check_runs'] ?? null;
            if (is_array($checkRuns)) {
                $deduped = [];
                foreach ($checkRuns as $run) {
                    $name = $run['name'] ?? '';
                    if (!isset($deduped[$name])) {
                        $deduped[$name] = $run;
                    }
                }
                $checkRuns = array_values($deduped);
                usort($checkRuns, fn (array $a, array $b) => strcmp($a['name'] ?? '', $b['name'] ?? ''));
            }
            return $checkRuns;
        } catch (\Exception $e) {
            $this->logException($e);
            return null;
        }
    }

    /**
     * Determine whether a GitHub Actions check run concluded with a failure status.
     *
     * @param array<string, mixed> $run
     */
    public static function isCheckRunFailed(array $run): bool
    {
        return in_array($run['conclusion'] ?? '', self::FAILED_CHECK_CONCLUSIONS, true);
    }

    public function updateRepoDetails(string $repoName, array $settings): bool
    {
        try {
            $res = $this->client->patch(sprintf(
                self::GITHUB_REPO_ENDPOINT,
                $repoName
            ), [
                'auth' => ['', $this->token],
                'body' => json_encode($settings),
            ]);

            unset($this->targetInfoCache[$repoName]);

            return $res->getStatusCode() === 200;
        } catch (\Exception $e) {
            $this->logException($e);
            return false;
        }
    }

    public function updateTeamPermission(
        string $orgName,
        string $teamName,
        string $repoName,
        string $permission
    ): bool {
        try {
            $res = $this->client->put(sprintf(
                self::GITHUB_TEAMS_ADD_ENDPOINT,
                $orgName,
                $teamName,
                $repoName,
            ), [
                'auth' => ['', $this->token],
                'body' => json_encode(['permission' => $permission]),
            ]);
            return $res->getStatusCode() == 204;
        } catch (\Exception $e) {
            $this->logException($e);
            return false;
        }
    }

    /**
     * Add webhook
     */
    public function addWebhook(
        string $target,
        string $webhookUrl,
        string $secret
    ) {
        try {
            $res = $this->client->post(sprintf(
                self::GITHUB_WEBHOOK_CREATE_ENDPOINT,
                $this->cleanTarget($target)
            ), [
                'auth' => ['', $this->token],
                'json' => [
                    'name' => 'web',
                    'active' => true,
                    'events' => ['push'],
                    'config' =>  [
                        'url' => $webhookUrl,
                        'content_type' => 'json',
                        'secret' => $secret,
                        'insecure_ssl' => false,
                    ],
                ],
            ]);

            return $res->getStatusCode() === 201;
        } catch (\Exception $e) {
            if (422 === $e->getCode()) {
                return true; // webhook already exists!
            }
            $this->logException($e);
            return false;
        }
    }

    /**
     * Get webhook
     *
     * @param string $target the target org/repo
     * @param string $webhookUrl the webhook URL to match
     *
     * @return bool
     */
    public function getWebhook(
        string $target,
        string $webhookUrl,
    ): string|null {
        // Get all webhooks for the repo
        try {
            $res = $this->client->get(sprintf(
                self::GITHUB_WEBHOOKS_LIST_ENDPOINT,
                $this->cleanTarget($target)
            ), [
                'auth' => ['', $this->token],
            ]);
        } catch (\Exception $e) {
            $this->logException($e);
            return false;
        }

        $webhooks = json_decode((string) $res->getBody(), true);

        $expectedBaseUrl = explode('?', $webhookUrl, 2)[0];

        // Find the webhook with the matching base URL (ignoring query parameters)
        foreach ($webhooks as $webhook) {
            if (isset($webhook['config']['url'])
                && explode('?', $webhook['config']['url'], 2)[0] === $expectedBaseUrl
            ) {
                return $webhook['id'];
            }
        }

        return null;
    }

    /**
     * Update webhook
     *
     * @param string $target the target org/repo
     * @param string $webhookId the webhook ID
     * @param string $secret the new secret
     * @param string $webhookUrl the new webhook URL to update
     *
     * @return bool
     */
    public function updateWebhook(
        string $target,
        string $webhookId,
        string $secret,
        string $url,
    ): bool {
        try {
            $res = $this->client->patch(sprintf(
                self::GITHUB_WEBHOOK_UPDATE_ENDPOINT,
                $this->cleanTarget($target),
                $webhookId
            ), [
                'auth' => ['', $this->token],
                'json' => [
                    'config' => [
                        'content_type' => 'json',
                        'insecure_ssl' => false,
                        'url' => $url,
                        'secret' => $secret,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            $this->logException($e);
            return false;
        }

        return $res->getStatusCode() === 200;
    }

    /**
     * Make sure the target is formatted properly.
     *
     * @param string $target The GitHub organization and repository ID separated
     *        by a forward slash, i.e. `organization/repository'.
     * @return string
     */
    private function cleanTarget($target)
    {
        return str_replace('.git', '', $target);
    }

    /**
     * Log an exception
     *
     * @param \Exception $e
     */
    private function logException(\Exception $e)
    {
        if ($this->output) {
            $this->output->writeln(sprintf(
                '<error>Exception: %s</error>',
                $e->getMessage()
            ));
        }
    }
}

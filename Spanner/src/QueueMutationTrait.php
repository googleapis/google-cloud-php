<?php
/**
 * Copyright 2026 Google Inc.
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

namespace Google\Cloud\Spanner;

use DateTimeInterface;
use Google\Cloud\Core\Timestamp as CoreTimestamp;
use InvalidArgumentException;

/**
 * Common helper methods used for creating array representations of queue
 * {@see \Google\Cloud\Spanner\V1\Mutation} operations (`Send` and `Ack`).
 *
 * Used by {@see \Google\Cloud\Spanner\Transaction} and
 * {@see \Google\Cloud\Spanner\Operation} (not {@see \Google\Cloud\Spanner\MutationGroup},
 * as Cloud Spanner's `BatchWrite` RPC does not support queue mutations).
 *
 * @internal
 */
trait QueueMutationTrait
{
    /**
     * Add a send mutation to enqueue a message to a Spanner Queue.
     *
     * Example:
     * ```
     * $transaction->send('TestQueue', [2], 'Hello, Queues!');
     * ```
     *
     * ```
     * // Schedule a message for future delivery.
     * use Google\Cloud\Spanner\Timestamp;
     *
     * $transaction->send('TestQueue', [2], 'Hello Again!', [
     *     'deliverTime' => new Timestamp(new DateTimeImmutable('+10 minutes'))
     * ]);
     * ```
     *
     * @param string $queue The queue to which the message will be sent.
     * @param array $key The primary key values of the message to be sent,
     *        ordered to match the queue's `PRIMARY KEY` clause.
     * @param mixed $payload The payload of the message (e.g. string,
     *        {@see \Google\Cloud\Spanner\Bytes},
     *        {@see \Google\Cloud\Spanner\Proto}, or JSON string).
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type Timestamp|DateTimeInterface|null $deliverTime The time at which
     *           Spanner will begin attempting to deliver the message. If not
     *           set, Spanner will deliver the message immediately.
     * }
     * @return $this Current object instance, to enable object chaining.
     * @throws InvalidArgumentException If `$queue` or `$key` is empty, an
     *         unknown option is provided, or `deliverTime` is invalid.
     */
    public function send(string $queue, array $key, mixed $payload, array $options = []): self
    {
        $this->mutationData[] = $this->sendMutation($queue, $key, $payload, $options);

        return $this;
    }

    /**
     * Add an ack mutation to acknowledge a message in a Spanner Queue.
     *
     * Example:
     * ```
     * $transaction->ack('TestQueue', [2]);
     * ```
     *
     * ```
     * // Acknowledge a message even if it does not exist or was already acked.
     * $transaction->ack('TestQueue', [2], [
     *     'ignoreNotFound' => true
     * ]);
     * ```
     *
     * @param string $queue The queue where the message to be acked is stored.
     * @param array $key The primary key values of the message to be acked,
     *        ordered to match the queue's `PRIMARY KEY` clause.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type bool $ignoreNotFound If true, the ack will succeed even if the
     *           message does not exist. **Defaults to** `false`.
     * }
     * @return $this Current object instance, to enable object chaining.
     * @throws InvalidArgumentException If `$queue` or `$key` is empty, an
     *         unknown option is provided, or `ignoreNotFound` is not a boolean.
     */
    public function ack(string $queue, array $key, array $options = []): self
    {
        $this->mutationData[] = $this->ackMutation($queue, $key, $options);

        return $this;
    }

    /**
     * Create a formatted send mutation.
     *
     * @internal
     * @param string $queue The queue name.
     * @param array $key The primary key values of the message, ordered to match
     *        the queue's `PRIMARY KEY` clause.
     * @param mixed $payload The message payload.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type Timestamp|DateTimeInterface|null $deliverTime The time at which
     *           Spanner will begin attempting to deliver the message.
     * }
     * @return array
     * @throws InvalidArgumentException If `$queue` or `$key` is empty, an
     *         unknown option is provided, or `deliverTime` is invalid.
     */
    public function sendMutation(string $queue, array $key, mixed $payload, array $options = []): array
    {
        $this->validateQueueAndKey($queue, $key);
        $this->validateAllowedQueueOptions($options, ['deliverTime']);

        $mapper = $this->getValueMapper();
        $send = [
            'queue' => $queue,
            'key' => $mapper->encodeValuesAsSimpleType(array_values($key)),
            'payload' => $mapper->encodeValuesAsSimpleType([$payload])[0],
        ];

        if (isset($options['deliverTime'])) {
            $deliverTime = $options['deliverTime'];
            if ($deliverTime instanceof DateTimeInterface) {
                $deliverTime = new Timestamp($deliverTime);
            } elseif (!$deliverTime instanceof CoreTimestamp) {
                throw new InvalidArgumentException(sprintf(
                    'deliverTime must be an instance of %s or %s.',
                    Timestamp::class,
                    DateTimeInterface::class
                ));
            }
            $nanos = $deliverTime->nanoSeconds();
            if ($nanos < 0 || $nanos > 999999999) {
                throw new InvalidArgumentException(sprintf(
                    'deliverTime nanoseconds must be between 0 and 999999999, got %d.',
                    $nanos
                ));
            }
            $send['deliverTime'] = $deliverTime->formatAsString();
        }

        return [
            Operation::OP_SEND => $send,
        ];
    }

    /**
     * Create a formatted ack mutation.
     *
     * @internal
     * @param string $queue The queue name.
     * @param array $key The primary key values of the message, ordered to match
     *        the queue's `PRIMARY KEY` clause.
     * @param array $options [optional] {
     *     Configuration options.
     *
     *     @type bool $ignoreNotFound If true, the ack succeeds even if the
     *           message does not exist.
     * }
     * @return array
     * @throws InvalidArgumentException If `$queue` or `$key` is empty, an
     *         unknown option is provided, or `ignoreNotFound` is not a boolean.
     */
    public function ackMutation(string $queue, array $key, array $options = []): array
    {
        $this->validateQueueAndKey($queue, $key);
        $this->validateAllowedQueueOptions($options, ['ignoreNotFound']);

        $ack = [
            'queue' => $queue,
            'key' => $this->getValueMapper()->encodeValuesAsSimpleType(array_values($key)),
        ];

        if (array_key_exists('ignoreNotFound', $options)) {
            if (!is_bool($options['ignoreNotFound'])) {
                throw new InvalidArgumentException('ignoreNotFound must be a boolean.');
            }
            $ack['ignoreNotFound'] = $options['ignoreNotFound'];
        }

        return [
            Operation::OP_ACK => $ack,
        ];
    }

    /**
     * Validate that a queue name and primary key are non-empty.
     *
     * @param string $queue
     * @param array $key
     * @return void
     * @throws InvalidArgumentException
     */
    private function validateQueueAndKey(string $queue, array $key): void
    {
        if ($queue === '') {
            throw new InvalidArgumentException('Queue name cannot be empty.');
        }

        if (empty($key)) {
            throw new InvalidArgumentException('Key cannot be empty.');
        }
    }

    /**
     * Validate that only allowed option keys are provided.
     *
     * @param array $options
     * @param array $allowedKeys
     * @return void
     * @throws InvalidArgumentException
     */
    private function validateAllowedQueueOptions(array $options, array $allowedKeys): void
    {
        $unknown = array_diff(array_keys($options), $allowedKeys);
        if (!empty($unknown)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown option(s): %s.',
                implode(', ', $unknown)
            ));
        }
    }
}

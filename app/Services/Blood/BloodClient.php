<?php

namespace App\Services\Blood;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * HTTP and PHP-fallback client for the Blood sidecar.
 *
 * Blood stays behind config('uac.blood.enabled', false). When the flag is off
 * or the sidecar cannot answer, the same stateless compute runs in PHP so
 * callers keep working without the sidecar.
 */
class BloodClient
{
    private const MAX_RECIPIENTS = 10_000;

    public function enabled(): bool
    {
        return (bool) config('uac.blood.enabled', false);
    }

    /**
     * Return one dispatch status per recipient.
     *
     * @param  array<int, int|string>  $recipients
     * @return array{notification_type: string, total: int, dispatched: int, failed: int, results: array<int, array{recipient_id: int, status: string, reason: string|null}>}
     */
    public function fanout(array $recipients, string $notificationType, ?int $maxConcurrency = null): array
    {
        $ids = $this->normalizeRecipients($recipients);
        $this->assertFanoutRequest($ids, $notificationType);

        if (! $this->enabled()) {
            return $this->fanoutFallback($ids, $notificationType);
        }

        $payload = [
            'recipients' => $ids,
            'notification_type' => $notificationType,
        ];

        if ($maxConcurrency !== null) {
            $payload['max_concurrency'] = $maxConcurrency;
        }

        try {
            $response = $this->client()->post('/fanout', $payload);

            if (! $response->successful()) {
                Log::warning('Blood fanout request failed; using PHP fallback.', [
                    'status' => $response->status(),
                ]);

                return $this->fanoutFallback($ids, $notificationType);
            }

            $data = $response->json();

            if (! is_array($data) || ! isset($data['results']) || ! is_array($data['results'])) {
                Log::warning('Blood fanout response was malformed; using PHP fallback.');

                return $this->fanoutFallback($ids, $notificationType);
            }

            return $data;
        } catch (Throwable $exception) {
            Log::warning('Blood fanout request failed; using PHP fallback.', [
                'error' => $exception->getMessage(),
            ]);

            return $this->fanoutFallback($ids, $notificationType);
        }
    }

    /**
     * Filter a JSON-like array with the Blood filter expression subset.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, mixed>
     */
    public function filter(array $items, string $expression): array
    {
        $items = array_values($items);

        if (! $this->enabled()) {
            return $this->filterFallback($items, $expression);
        }

        try {
            $response = $this->client()->post('/filter', [
                'items' => $items,
                'filter' => $expression,
            ]);

            if (! $response->successful()) {
                Log::warning('Blood filter request failed; using PHP fallback.', [
                    'status' => $response->status(),
                ]);

                return $this->filterFallback($items, $expression);
            }

            $data = $response->json();

            if (! is_array($data) || ! array_is_list($data)) {
                Log::warning('Blood filter response was malformed; using PHP fallback.');

                return $this->filterFallback($items, $expression);
            }

            return $data;
        } catch (Throwable $exception) {
            Log::warning('Blood filter request failed; using PHP fallback.', [
                'error' => $exception->getMessage(),
            ]);

            return $this->filterFallback($items, $expression);
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('services.blood.url'))
            ->acceptJson()
            ->asJson()
            ->timeout(max(1, (int) config('services.blood.timeout', 5)));
    }

    /**
     * @param  array<int, int|string>  $recipients
     * @return array<int, int>
     */
    private function normalizeRecipients(array $recipients): array
    {
        $ids = [];

        foreach (array_values($recipients) as $recipient) {
            if (! is_int($recipient) && ! ctype_digit((string) $recipient)) {
                throw new InvalidArgumentException('Recipient IDs must be non-negative integers.');
            }

            $ids[] = (int) $recipient;
        }

        foreach ($ids as $id) {
            if ($id < 0) {
                throw new InvalidArgumentException('Recipient IDs must be non-negative integers.');
            }
        }

        return $ids;
    }

    /**
     * @param  array<int, int>  $ids
     */
    private function assertFanoutRequest(array $ids, string $notificationType): void
    {
        if (trim($notificationType) === '') {
            throw new InvalidArgumentException('Notification type must not be empty.');
        }

        if (count($ids) > self::MAX_RECIPIENTS) {
            throw new InvalidArgumentException('Fanout accepts at most '.self::MAX_RECIPIENTS.' recipients.');
        }
    }

    /**
     * @param  array<int, int>  $ids
     * @return array{notification_type: string, total: int, dispatched: int, failed: int, results: array<int, array{recipient_id: int, status: string, reason: string|null}>}
     */
    private function fanoutFallback(array $ids, string $notificationType): array
    {
        $results = [];
        $dispatched = 0;
        $failed = 0;

        foreach ($ids as $id) {
            if ($id === 0) {
                $results[] = [
                    'recipient_id' => $id,
                    'status' => 'failed',
                    'reason' => 'invalid recipient id',
                ];
                $failed++;
            } else {
                $results[] = [
                    'recipient_id' => $id,
                    'status' => 'dispatched',
                    'reason' => null,
                ];
                $dispatched++;
            }
        }

        return [
            'notification_type' => $notificationType,
            'total' => count($results),
            'dispatched' => $dispatched,
            'failed' => $failed,
            'results' => $results,
        ];
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, mixed>
     */
    private function filterFallback(array $items, string $expression): array
    {
        $ast = $this->parseFilter($expression);
        $filtered = [];

        foreach ($items as $item) {
            if ($this->evaluateFilterNode($ast, $item)) {
                $filtered[] = $item;
            }
        }

        return $filtered;
    }

    private function parseFilter(string $expression): array
    {
        $position = 0;
        $node = $this->parseOr($expression, $position);
        $this->skipWhitespace($expression, $position);

        if ($position !== strlen($expression)) {
            throw new InvalidArgumentException('Invalid blood filter expression at offset '.$position.'.');
        }

        return $node;
    }

    private function parseOr(string $source, int &$position): array
    {
        $left = $this->parseAnd($source, $position);

        while (true) {
            $this->skipWhitespace($source, $position);

            if (! $this->consume($source, $position, '||')) {
                break;
            }

            $right = $this->parseAnd($source, $position);
            $left = ['type' => 'or', 'left' => $left, 'right' => $right];
        }

        return $left;
    }

    private function parseAnd(string $source, int &$position): array
    {
        $left = $this->parsePrimary($source, $position);

        while (true) {
            $this->skipWhitespace($source, $position);

            if (! $this->consume($source, $position, '&&')) {
                break;
            }

            $right = $this->parsePrimary($source, $position);
            $left = ['type' => 'and', 'left' => $left, 'right' => $right];
        }

        return $left;
    }

    private function parsePrimary(string $source, int &$position): array
    {
        $this->skipWhitespace($source, $position);

        if ($position < strlen($source) && $source[$position] === '(') {
            $position++;
            $node = $this->parseOr($source, $position);
            $this->skipWhitespace($source, $position);

            if (! $this->consume($source, $position, ')')) {
                throw new InvalidArgumentException('Invalid blood filter expression: expected closing parenthesis.');
            }

            return $node;
        }

        return $this->parseComparison($source, $position);
    }

    private function parseComparison(string $source, int &$position): array
    {
        $path = $this->parsePath($source, $position);
        $operator = $this->parseOperator($source, $position);
        $literal = $this->parseLiteral($source, $position);

        return [
            'type' => 'compare',
            'path' => $path,
            'operator' => $operator,
            'literal' => $literal,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function parsePath(string $source, int &$position): array
    {
        $this->skipWhitespace($source, $position);

        if (! $this->consume($source, $position, '.')) {
            throw new InvalidArgumentException('Invalid blood filter expression: expected a path starting with ".".');
        }

        $parts = [$this->parseIdentifier($source, $position)];

        while ($position < strlen($source) && $source[$position] === '.') {
            $position++;
            $parts[] = $this->parseIdentifier($source, $position);
        }

        return $parts;
    }

    private function parseIdentifier(string $source, int &$position): string
    {
        $start = $position;

        if ($position >= strlen($source) || preg_match('/^[A-Za-z_]$/', $source[$position]) !== 1) {
            throw new InvalidArgumentException('Invalid blood filter expression at offset '.$position.'.');
        }

        $position++;

        while ($position < strlen($source) && preg_match('/^[A-Za-z0-9_]$/', $source[$position]) === 1) {
            $position++;
        }

        return substr($source, $start, $position - $start);
    }

    private function parseOperator(string $source, int &$position): string
    {
        $this->skipWhitespace($source, $position);

        foreach (['==', '!=', '<=', '>='] as $operator) {
            if ($this->consume($source, $position, $operator)) {
                return $operator;
            }
        }

        foreach (['<', '>'] as $operator) {
            if ($this->consume($source, $position, $operator)) {
                return $operator;
            }
        }

        throw new InvalidArgumentException('Invalid blood filter expression at offset '.$position.'.');
    }

    private function parseLiteral(string $source, int &$position): array
    {
        $this->skipWhitespace($source, $position);

        if ($this->consume($source, $position, 'null')) {
            return ['kind' => 'null'];
        }

        if ($this->consume($source, $position, 'true')) {
            return ['kind' => 'bool', 'value' => true];
        }

        if ($this->consume($source, $position, 'false')) {
            return ['kind' => 'bool', 'value' => false];
        }

        if ($position < strlen($source) && $source[$position] === '"') {
            $start = $position;
            $position++;
            $escaped = false;
            $closed = false;

            while ($position < strlen($source)) {
                $character = $source[$position];

                if ($escaped) {
                    $escaped = false;
                    $position++;
                } elseif ($character === '\\') {
                    $escaped = true;
                    $position++;
                } elseif ($character === '"') {
                    $position++;
                    $closed = true;
                    break;
                } else {
                    $position++;
                }
            }

            if (! $closed) {
                throw new InvalidArgumentException('Invalid blood filter expression: unterminated string at offset '.$start.'.');
            }

            $decoded = json_decode(substr($source, $start, $position - $start), true);

            if (! is_string($decoded)) {
                throw new InvalidArgumentException('Invalid blood filter string literal at offset '.$start.'.');
            }

            return ['kind' => 'str', 'value' => $decoded];
        }

        $start = $position;
        $digits = 0;

        if ($position < strlen($source) && $source[$position] === '-') {
            $position++;
        }

        while ($position < strlen($source)) {
            $character = $source[$position];

            if ($character >= '0' && $character <= '9') {
                $digits++;
                $position++;
            } elseif (in_array($character, ['.', 'e', 'E', '+', '-'], true)) {
                $position++;
            } else {
                break;
            }
        }

        $raw = substr($source, $start, $position - $start);

        if ($digits === 0 || preg_match('/^-?(?:0|[1-9]\d*)(?:\.\d+)?(?:[eE][+-]?\d+)?$/', $raw) !== 1) {
            throw new InvalidArgumentException('Invalid blood filter expression at offset '.$start.'.');
        }

        return ['kind' => 'number', 'value' => (float) $raw];
    }

    private function skipWhitespace(string $source, int &$position): void
    {
        while ($position < strlen($source) && in_array($source[$position], [' ', "\t", "\n", "\r"], true)) {
            $position++;
        }
    }

    private function consume(string $source, int &$position, string $literal): bool
    {
        $length = strlen($literal);

        if (substr($source, $position, $length) !== $literal) {
            return false;
        }

        $position += $length;

        return true;
    }

    private function evaluateFilterNode(array $node, mixed $item): bool
    {
        return match ($node['type']) {
            'compare' => $this->compareFilterValue(
                $this->resolveFilterPath($item, $node['path']),
                $node['operator'],
                $node['literal'],
            ),
            'and' => $this->evaluateFilterNode($node['left'], $item)
                && $this->evaluateFilterNode($node['right'], $item),
            'or' => $this->evaluateFilterNode($node['left'], $item)
                || $this->evaluateFilterNode($node['right'], $item),
            default => throw new InvalidArgumentException('Unknown blood filter node.'),
        };
    }

    /**
     * @param  array<int, string>  $path
     */
    private function resolveFilterPath(mixed $item, array $path): mixed
    {
        $current = $item;

        foreach ($path as $segment) {
            if (! is_array($current) || ! array_key_exists($segment, $current)) {
                return null;
            }

            $current = $current[$segment];
        }

        return $current;
    }

    private function compareFilterValue(mixed $value, string $operator, array $literal): bool
    {
        if ($operator === '==') {
            return $this->filterValuesEqual($value, $literal);
        }

        if ($operator === '!=') {
            return ! $this->filterValuesEqual($value, $literal);
        }

        return match ($literal['kind']) {
            'number' => is_int($value) || is_float($value)
                ? $this->applyOrdering((float) $value <=> (float) $literal['value'], $operator)
                : false,
            'str' => is_string($value)
                ? $this->applyOrdering(strcmp($value, $literal['value']) <=> 0, $operator)
                : false,
            default => false,
        };
    }

    private function filterValuesEqual(mixed $value, array $literal): bool
    {
        return match ($literal['kind']) {
            'null' => $value === null,
            'bool' => is_bool($value) && $value === $literal['value'],
            'str' => is_string($value) && $value === $literal['value'],
            'number' => (is_int($value) || is_float($value))
                && (float) $value === (float) $literal['value'],
            default => false,
        };
    }

    private function applyOrdering(int $comparison, string $operator): bool
    {
        return match ($operator) {
            '<' => $comparison < 0,
            '<=' => $comparison <= 0,
            '>' => $comparison > 0,
            '>=' => $comparison >= 0,
            default => false,
        };
    }
}

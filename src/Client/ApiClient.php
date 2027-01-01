<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\Client;

use GoSuccess\Enhance\Base\AbstractDto;
use GoSuccess\Enhance\Contract\HttpClientInterface;
use GoSuccess\Enhance\Enum\HttpMethod;
use GoSuccess\Enhance\Exception\ApiException;
use GoSuccess\Enhance\Exception\BadRequestException;
use GoSuccess\Enhance\Exception\ConflictException;
use GoSuccess\Enhance\Exception\ForbiddenException;
use GoSuccess\Enhance\Exception\NotFoundException;
use GoSuccess\Enhance\Exception\RateLimitException;
use GoSuccess\Enhance\Exception\RequestException;
use GoSuccess\Enhance\Exception\ServerException;
use GoSuccess\Enhance\Exception\TransportException;
use GoSuccess\Enhance\Exception\UnauthorizedException;
use GoSuccess\Enhance\Http\CurlTransport;
use GoSuccess\Enhance\Http\Response;
use GoSuccess\Enhance\Http\Transport;

/**
 * cURL-based HTTP client for the Enhance API.
 *
 * Handles authentication, JSON (and multipart/binary) payloads, idempotency-aware
 * retries with exponential backoff for transient failures, and maps error
 * responses onto the typed exception hierarchy. Depends only on the cURL extension.
 */
final class ApiClient implements HttpClientInterface
{
    /**
     * PUT requests that must not be repeated: a first attempt that was applied
     * invalidates the password or user name the second one is sent with.
     */
    private const array SINGLE_ATTEMPT = [
        '~^/email-client/password$~',
        '~/joomla/users/[^/]+/username$~',
    ];

    /**
     * Query parameters that take a comma-separated list; their commas separate
     * the values and stay unencoded.
     */
    private const array COMMA_SEPARATED = ['roles', 'servers'];

    private readonly Transport $transport;

    public function __construct(
        private readonly Configuration $config,
        ?Transport $transport = null,
    ) {
        $this->transport = $transport ?? new CurlTransport();
    }

    public function request(
        HttpMethod $method,
        string $endpoint,
        array $query = [],
        mixed $body = null,
        ?string $contentType = null,
        array $headers = [],
    ): Response {
        $url = $this->config->host . $endpoint;
        $queryString = $this->buildQuery($query);

        if ($queryString !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?') . $queryString;
        }

        $attempt = 0;

        while (true) {
            $attempt++;

            [$response, $failure] = $this->execute($method, $url, $body, $contentType, $headers);

            if ($failure === null && $response instanceof Response && ! $this->isRetryable($response->statusCode)) {
                return $this->handle($response);
            }

            if ($attempt <= $this->config->maxRetries && $this->shouldRetry($method, $response, $failure, $endpoint)) {
                $this->wait($attempt, $response);

                continue;
            }

            if ($failure !== null) {
                throw new TransportException(
                    \sprintf('HTTP request to %s failed: %s', $url, $failure->getMessage()),
                    0,
                    ['url' => $url, 'method' => $method->value],
                    $failure,
                );
            }

            /** @var Response $response */
            return $this->handle($response);
        }
    }

    /**
     * Execute a single request attempt.
     *
     * @param array<string, string> $extraHeaders
     * @return array{0: Response|null, 1: TransportException|null} Tuple of response and transport failure
     */
    private function execute(HttpMethod $method, string $url, mixed $body, ?string $contentType, array $extraHeaders): array
    {
        if ($url === '') {
            throw new RequestException('Request URL must not be empty');
        }

        $headers = $this->buildHeaders($extraHeaders);
        $payload = $this->encodeBody($body, $contentType, $headers);

        try {
            $raw = $this->transport->send($method, $url, $headers, $payload, $this->config);
        } catch (TransportException $e) {
            return [null, $e];
        }

        return [new Response($raw->status, $this->decode($raw->body), $raw->body, $raw->headers), null];
    }

    /**
     * Build the request header lines, letting caller-supplied headers replace
     * the defaults rather than being sent alongside them.
     *
     * @param array<string, string> $extraHeaders
     * @return list<string>
     */
    private function buildHeaders(array $extraHeaders): array
    {
        $byName = [
            'accept' => 'Accept: application/json',
            'authorization' => 'Authorization: Bearer ' . $this->config->accessToken,
            'user-agent' => 'User-Agent: ' . $this->config->userAgent,
        ];

        foreach ($extraHeaders as $name => $value) {
            $byName[strtolower($name)] = $name . ': ' . $value;
        }

        return array_values($byName);
    }

    /**
     * Encode the request body and append the matching Content-Type header.
     *
     * @param list<string> $headers
     * @return string|array<string, mixed>|null
     */
    private function encodeBody(mixed $body, ?string $contentType, array &$headers): string|array|null
    {
        if ($body === null) {
            return null;
        }

        if ($contentType === 'multipart/form-data') {
            // Let cURL build the multipart body and boundary from the array.
            return \is_array($body) ? $body : [];
        }

        if ($contentType !== null && $contentType !== 'application/json') {
            $headers[] = 'Content-Type: ' . $contentType;

            return \is_string($body) ? $body : (string)$body;
        }

        $headers[] = 'Content-Type: application/json';

        // Every DTO in the body is a JSON object, so an empty one is sent as {} rather than [].
        return json_encode(AbstractDto::toJsonValue($body), JSON_THROW_ON_ERROR);
    }

    private function decode(string $rawBody): mixed
    {
        if (trim($rawBody) === '') {
            return null;
        }

        try {
            return json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            // Some endpoints return a bare, unquoted string (e.g. a version number).
            return trim($rawBody, "\" \n\r\t");
        }
    }

    /**
     * Build a query string, expanding array values into repeated keys
     * (OpenAPI "form"/explode style) and normalizing enums and booleans.
     *
     * @param array<string, scalar|\BackedEnum|array<int, scalar|\BackedEnum>|null> $query
     */
    private function buildQuery(array $query): string
    {
        $pairs = [];

        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }

            foreach (\is_array($value) ? $value : [$value] as $item) {
                if ($item instanceof \BackedEnum) {
                    $item = $item->value;
                }

                if (\is_bool($item)) {
                    $item = $item ? 'true' : 'false';
                }

                $encoded = rawurlencode((string)$item);

                if (\in_array($key, self::COMMA_SEPARATED, true)) {
                    $encoded = str_replace('%2C', ',', $encoded);
                }

                $pairs[] = rawurlencode($key) . '=' . $encoded;
            }
        }

        return implode('&', $pairs);
    }

    private function handle(Response $response): Response
    {
        // Redirects are a documented outcome for the SSO endpoints rather than
        // an error, so they are handed back instead of raising an exception.
        if ($response->isSuccess || $response->isRedirect) {
            return $response;
        }

        $context = ['status' => $response->statusCode, 'body' => $response->decoded];
        $message = $this->messageFor($response);

        throw match ($response->statusCode) {
            400 => new BadRequestException($message, 400, $context),
            401 => new UnauthorizedException($message, 401, $context),
            403 => new ForbiddenException($message, 403, $context),
            404 => new NotFoundException($message, 404, $context),
            409 => new ConflictException($message, 409, $context),
            429 => new RateLimitException($message, 429, $context),
            default => $response->statusCode >= 500
                ? new ServerException($message, $response->statusCode, $context)
                : new ApiException($message, $response->statusCode, $context),
        };
    }

    private function messageFor(Response $response): string
    {
        $decoded = $response->decoded;

        if (\is_array($decoded)) {
            foreach (['message', 'error', 'detail'] as $key) {
                if (isset($decoded[$key]) && \is_string($decoded[$key])) {
                    return $decoded[$key];
                }
            }
        }

        if (\is_string($decoded) && $decoded !== '') {
            return $decoded;
        }

        return \sprintf('Enhance API returned HTTP %d', $response->statusCode);
    }

    private function isRetryable(int $statusCode): bool
    {
        return $statusCode === 429 || $statusCode >= 500;
    }

    /**
     * Decide whether a failed attempt may be safely retried.
     *
     * A 429 is always safe (the request was rejected, not processed), unless the
     * caller turned retrying it off. Transport
     * errors and 5xx responses are only retried for idempotent methods, so that
     * a POST/PATCH that may already have been applied is never repeated.
     */
    private function shouldRetry(HttpMethod $method, ?Response $response, ?TransportException $failure, string $endpoint = ''): bool
    {
        if ($failure !== null) {
            return $this->isIdempotent($method, $endpoint);
        }

        if (! $response instanceof Response) {
            return false;
        }

        if ($response->statusCode === 429) {
            return $this->config->retryOnRateLimit;
        }

        return $response->statusCode >= 500 && $this->isIdempotent($method, $endpoint);
    }

    private function isIdempotent(HttpMethod $method, string $endpoint): bool
    {
        foreach (self::SINGLE_ATTEMPT as $pattern) {
            if ($method === HttpMethod::PUT && preg_match($pattern, $endpoint) === 1) {
                return false;
            }
        }

        return match ($method) {
            HttpMethod::GET, HttpMethod::PUT, HttpMethod::DELETE => true,
            HttpMethod::POST, HttpMethod::PATCH => false,
        };
    }

    /**
     * Wait before the next retry.
     */
    private function wait(int $attempt, ?Response $response): void
    {
        usleep($this->retryDelay($attempt, $response));
    }

    /**
     * Delay before the next retry, in microseconds. Honors a Retry-After
     * header (seconds or an HTTP date), capped at a minute; without a usable
     * one it falls back to exponential backoff.
     */
    private function retryDelay(int $attempt, ?Response $response): int
    {
        $retryAfter = $response?->header('retry-after');

        if ($retryAfter !== null) {
            $seconds = is_numeric($retryAfter)
                ? (int)$retryAfter
                : max(0, ((int)strtotime($retryAfter)) - time());

            if ($seconds > 0) {
                return min($seconds, 60) * 1_000_000;
            }
        }

        // Exponential backoff: 100ms, 200ms, 400ms, ...
        return (int)(100_000 * 2 ** ($attempt - 1));
    }
}

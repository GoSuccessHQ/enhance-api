<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\Base;

use GoSuccess\Enhance\Client\Configuration;
use GoSuccess\Enhance\Contract\HttpClientInterface;

/**
 * Base class for all API resources, holding the HTTP client and configuration.
 */
abstract class AbstractResource
{
    public function __construct(
        protected readonly HttpClientInterface $client,
        protected readonly Configuration $config,
    ) {
    }

    /**
     * Resolve the organization id, falling back to the configured default.
     *
     * Validated here rather than on the Configuration so that the endpoints
     * which are not scoped to an organization stay usable without one.
     *
     * @throws \InvalidArgumentException When neither an explicit nor a configured id is available
     */
    protected function orgId(?string $orgId): string
    {
        $resolved = $orgId ?? $this->config->orgId;

        if (trim($resolved) === '') {
            throw new \InvalidArgumentException(
                'This endpoint is scoped to an organization, but no organization id was given: '
                . 'pass one to the method or configure a default one.',
            );
        }

        return $resolved;
    }

    /**
     * Encode a value as one segment of a request path.
     *
     * Characters a segment may contain as they are (RFC 3986, pchar), such as
     * the @ of an email address, stay unencoded.
     *
     * @throws \InvalidArgumentException When the value is a dot segment, which would address the parent resource
     */
    protected function segment(string $value): string
    {
        if ($value === '.' || $value === '..') {
            throw new \InvalidArgumentException(\sprintf('"%s" cannot be used as a path parameter.', $value));
        }

        return strtr(rawurlencode($value), [
            '%21' => '!', '%24' => '$', '%26' => '&', '%27' => "'", '%28' => '(', '%29' => ')', '%2A' => '*',
            '%2B' => '+', '%2C' => ',', '%3A' => ':', '%3B' => ';', '%3D' => '=', '%40' => '@',
        ]);
    }

    /**
     * Join a list for a query parameter that takes one comma-separated value
     * (OpenAPI "form" style with "explode: false").
     *
     * @param array<int, string|\BackedEnum>|null $values
     */
    protected function commaSeparated(?array $values): ?string
    {
        if ($values === null || $values === []) {
            return null;
        }

        return implode(',', array_map(
            static fn (string|\BackedEnum $value): string => $value instanceof \BackedEnum ? (string)$value->value : $value,
            $values,
        ));
    }
}

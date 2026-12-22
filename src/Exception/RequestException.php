<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\Exception;

/**
 * Thrown when a request fails before any HTTP response is received: it cannot
 * be sent at all, or the transport failed ({@see TransportException}).
 */
class RequestException extends ApiException
{
}

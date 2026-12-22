<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\Exception;

/**
 * A request did not reach the API or got no answer: connection error,
 * timeout or a refused response. Thrown by a {@see \GoSuccess\Enhance\Http\Transport};
 * when the client does not retry it (any further), it throws a TransportException
 * with the original one as previous.
 */
class TransportException extends RequestException
{
}

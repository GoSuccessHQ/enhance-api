<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\DTO;

use GoSuccess\Enhance\Base\AbstractDto;

/**
 * DTO for the EnvironmentVariable schema.
 *
 * One environment variable of a persistent app. The value is a secret.
 */
class EnvironmentVariable extends AbstractDto
{
    public ?string $key = null;

    public ?string $value = null;
}

<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\DTO;

use GoSuccess\Enhance\Base\AbstractDto;

/**
 * DTO for the UpdatePersistentAppEnv schema.
 */
class UpdatePersistentAppEnv extends AbstractDto
{
    /**
     * The new environment as a list of EnvironmentVariable (replaces the whole
     * environment, at most 100 entries), or an UnsetType to delete every variable.
     *
     * @var array<int, EnvironmentVariable>|UnsetType|null
     */
    public mixed $env = null;
}

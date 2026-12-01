<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\DTO;

use GoSuccess\Enhance\Attribute\ArrayItemType;
use GoSuccess\Enhance\Base\AbstractDto;
use GoSuccess\Enhance\Enum\PersistentAppKind;
use GoSuccess\Enhance\Enum\PersistentAppStartMode;

/**
 * DTO for the PersistentApp schema.
 */
class PersistentApp extends AbstractDto
{
    public ?PersistentAppProxyDetails $proxyDetails = null;

    public ?PersistentAppStartMode $startMode = null;

    public ?string $command = null;

    public ?string $workingDirectory = null;

    public ?string $nodeVersion = null;

    public ?PersistentAppKind $appKind = null;

    /**
     * Environment variables of the app; accepted on creation, never returned by a listing.
     * @var array<int, \GoSuccess\Enhance\DTO\EnvironmentVariable>
     */
    #[ArrayItemType('dto', \GoSuccess\Enhance\DTO\EnvironmentVariable::class)]
    public ?array $env = null;
}

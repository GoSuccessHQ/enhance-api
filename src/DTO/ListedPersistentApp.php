<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\DTO;

use GoSuccess\Enhance\Attribute\ArrayItemType;
use GoSuccess\Enhance\Base\AbstractDto;
use GoSuccess\Enhance\Enum\PersistentAppKind;
use GoSuccess\Enhance\Enum\PersistentAppStartMode;

/**
 * DTO for the ListedPersistentApp schema.
 */
class ListedPersistentApp extends AbstractDto
{
    public ?PersistentAppProxyDetails $proxyDetails = null;

    public ?PersistentAppStartMode $startMode = null;

    public ?string $command = null;

    public ?string $workingDirectory = null;

    public ?string $nodeVersion = null;

    public ?string $id = null;

    public ?PersistentAppKind $appKind = null;

    /**
     * Part of the schema, but a listing never carries the values; see $envKeys.
     * @var array<int, \GoSuccess\Enhance\DTO\EnvironmentVariable>
     */
    #[ArrayItemType('dto', \GoSuccess\Enhance\DTO\EnvironmentVariable::class)]
    public ?array $env = null;

    /**
     * Names of the environment variables of the app; the values come from getWebsitePersistentAppEnv.
     * @var string[]
     */
    #[ArrayItemType('string')]
    public ?array $envKeys = null;
}

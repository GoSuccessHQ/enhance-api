<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\DTO;

use GoSuccess\Enhance\Attribute\ArrayItemType;
use GoSuccess\Enhance\Base\AbstractDto;

/**
 * DTO for the LoginMemberships schema.
 */
class LoginMemberships extends AbstractDto
{
    /** @var array<int, \GoSuccess\Enhance\DTO\LoginMembership> */
    #[ArrayItemType('dto', \GoSuccess\Enhance\DTO\LoginMembership::class)]
    public ?array $memberships = null;

    /**
     * Set when the login is not complete because a two-factor PIN is pending
     * (the SessionResult of a 201 response): "email" or "otp". The memberships
     * are null then.
     */
    public ?string $authMethod = null;
}

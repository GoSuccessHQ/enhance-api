<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\Attribute;

use Attribute;

/**
 * Marks an array property that stands for a JSON object, so that an empty
 * array is sent as {} rather than [].
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class JsonObject
{
}

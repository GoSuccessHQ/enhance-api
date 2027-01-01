<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\Base;

use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use GoSuccess\Enhance\Attribute\ArrayItemType;
use GoSuccess\Enhance\Attribute\JsonObject;
use JsonSerializable;
use ReflectionNamedType;
use ReflectionProperty;

/**
 * Base class for all data transfer objects.
 *
 * Provides reflection-based hydration from API responses ({@see fromArray})
 * and JSON serialization for request bodies ({@see jsonSerialize}). Property
 * metadata is reflected once per class and cached.
 *
 * @phpstan-consistent-constructor
 */
abstract class AbstractDto implements JsonSerializable
{
    /**
     * Cached property metadata keyed by class name.
     *
     * @var array<class-string, array<string, array{kind: string, class: class-string|null, itemKind: string|null, itemClass: class-string|null, jsonObject: bool}>>
     */
    private static array $metaCache = [];

    /**
     * Property names that should be serialized as an explicit null, even though
     * their value is null. Used to clear fields in PATCH/update requests.
     *
     * @var array<string, true>
     */
    protected array $explicitNulls = [];

    /**
     * Mark one or more properties to be sent as an explicit null in the request
     * body. Use this to clear a field via an update endpoint, since by default
     * null properties are omitted.
     *
     * @return $this
     */
    public function setNull(string ...$properties): static
    {
        foreach ($properties as $property) {
            $this->explicitNulls[$property] = true;
        }

        return $this;
    }

    /**
     * Create an instance from an API response payload.
     *
     * @param array<string, mixed>|object $data
     */
    public static function fromArray(array|object $data): static
    {
        $data = (array)$data;
        $dto = new static();

        foreach (self::meta(static::class) as $name => $meta) {
            if (! \array_key_exists($name, $data)) {
                continue;
            }

            $dto->{$name} = self::cast($data[$name], $meta);
        }

        return $dto;
    }

    /**
     * Serialize the DTO for a JSON request body. Null properties are omitted
     * unless they were marked via {@see setNull()}.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $out = [];

        foreach (self::meta(static::class) as $name => $meta) {
            if (isset($this->{$name})) {
                $value = $this->{$name};
                $out[$name] = $meta['jsonObject'] && $value === [] ? new \stdClass() : self::encode($value);
            } elseif (isset($this->explicitNulls[$name])) {
                $out[$name] = null;
            }
        }

        return $out;
    }

    /**
     * @param array{kind: string, class: class-string|null, itemKind: string|null, itemClass: class-string|null} $meta
     */
    private static function cast(mixed $value, array $meta): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($meta['kind']) {
            'int' => \is_numeric($value) ? (int)$value : null,
            'float' => \is_numeric($value) ? (float)$value : null,
            'string' => \is_scalar($value) ? (string)$value : null,
            'bool' => self::toBool($value),
            'datetime' => self::toDateTime($value),
            'enum' => self::toEnum($meta['class'], $value),
            'dto' => self::toDto($meta['class'], $value),
            'array' => self::toArray($value, $meta),
            default => $value,
        };
    }

    /**
     * @param array{itemKind: string|null, itemClass: class-string|null} $meta
     * @return array<int|string, mixed>
     */
    private static function toArray(mixed $value, array $meta): array
    {
        if (! \is_array($value)) {
            return [];
        }

        return match ($meta['itemKind']) {
            'dto' => array_map(static fn (mixed $item): mixed => self::toDto($meta['itemClass'], $item), $value),
            'enum' => array_map(static fn (mixed $item): mixed => self::toEnum($meta['itemClass'], $item), $value),
            'int' => array_map(static fn (mixed $item): ?int => \is_numeric($item) ? (int)$item : null, $value),
            'float' => array_map(static fn (mixed $item): ?float => \is_numeric($item) ? (float)$item : null, $value),
            'string' => array_map(static fn (mixed $item): ?string => \is_scalar($item) ? (string)$item : null, $value),
            default => $value,
        };
    }

    /**
     * @param class-string|null $class
     */
    private static function toEnum(?string $class, mixed $value): ?BackedEnum
    {
        if ($class === null || ! is_subclass_of($class, BackedEnum::class) || ! (\is_string($value) || \is_int($value))) {
            return null;
        }

        return $class::tryFrom($value);
    }

    /**
     * @param class-string|null $class
     */
    private static function toDto(?string $class, mixed $value): ?self
    {
        if ($class === null || ! is_subclass_of($class, self::class) || ! (\is_array($value) || \is_object($value))) {
            return null;
        }

        return $class::fromArray($value);
    }

    private static function toDateTime(mixed $value): ?DateTimeImmutable
    {
        if (! \is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }

    private static function toBool(mixed $value): ?bool
    {
        if (\is_bool($value)) {
            return $value;
        }

        return match (\is_string($value) ? strtolower(trim($value)) : $value) {
            true, 1, '1', 'true' => true,
            false, 0, '0', 'false' => false,
            default => null,
        };
    }

    /**
     * Prepare a request body for json_encode(): DTOs, enums and dates anywhere
     * in it are converted, and every DTO becomes a JSON object, {} when empty.
     */
    public static function toJsonValue(mixed $value): mixed
    {
        return self::encode($value);
    }

    private static function encode(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof self) {
            $out = $value->jsonSerialize();

            // A nested DTO is a JSON object too, even when no field is set.
            return $out === [] ? new \stdClass() : $out;
        }

        if (\is_array($value)) {
            return array_map(self::encode(...), $value);
        }

        return $value;
    }

    /**
     * Reflect and cache property metadata for the given class.
     *
     * @param class-string<self> $class
     * @return array<string, array{kind: string, class: class-string|null, itemKind: string|null, itemClass: class-string|null, jsonObject: bool}>
     */
    private static function meta(string $class): array
    {
        if (isset(self::$metaCache[$class])) {
            return self::$metaCache[$class];
        }

        $meta = [];

        foreach (new \ReflectionClass($class)->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic()) {
                continue;
            }

            $type = $property->getType();
            $typeName = $type instanceof ReflectionNamedType ? $type->getName() : 'mixed';

            $entry = [
                'kind' => 'mixed',
                'class' => null,
                'itemKind' => null,
                'itemClass' => null,
                'jsonObject' => $property->getAttributes(JsonObject::class) !== [],
            ];

            if ($typeName === 'array') {
                $entry['kind'] = 'array';
                [$entry['itemKind'], $entry['itemClass']] = self::arrayItem($property);
            } elseif (\in_array($typeName, ['int', 'float', 'string', 'bool'], true)) {
                $entry['kind'] = $typeName;
            } elseif ($typeName === DateTimeImmutable::class) {
                $entry['kind'] = 'datetime';
            } elseif (is_subclass_of($typeName, BackedEnum::class)) {
                $entry['kind'] = 'enum';
                $entry['class'] = $typeName;
            } elseif (is_subclass_of($typeName, self::class)) {
                $entry['kind'] = 'dto';
                $entry['class'] = $typeName;
            }

            $meta[$property->getName()] = $entry;
        }

        return self::$metaCache[$class] = $meta;
    }

    /**
     * @return array{0: string|null, 1: class-string|null}
     */
    private static function arrayItem(ReflectionProperty $property): array
    {
        $attributes = $property->getAttributes(ArrayItemType::class);

        if ($attributes === []) {
            return [null, null];
        }

        $instance = $attributes[0]->newInstance();

        return [$instance->type, $instance->class];
    }
}

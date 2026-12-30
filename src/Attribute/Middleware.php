<?php

declare(strict_types=1);

namespace SuperKernel\HttpServer\Attribute;

use Attribute;
use InvalidArgumentException;

/**
 * Declares PSR-15 middleware for every listener, or for the one Server listener that it names.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Middleware
{
    /**
     * @param non-empty-string|null $listener The name of the Server listener; null applies it to every listener
     */
    public function __construct(public ?string $listener = null)
    {
        if ('' === $listener) {
            throw new InvalidArgumentException('HTTP middleware listener name must be non-empty when provided.');
        }
    }
}

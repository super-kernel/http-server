<?php

declare(strict_types=1);

namespace SuperKernel\HttpServer\Attribute;

use Attribute;
use InvalidArgumentException;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Controller
{
    /**
     * @param non-empty-string $listener The name of the Server listener whose requests the controller serves
     */
    public function __construct(public string $prefix = '', public string $listener = 'http')
    {
        if ('' === $listener) {
            throw new InvalidArgumentException('HTTP controller listener name must be non-empty.');
        }
    }
}

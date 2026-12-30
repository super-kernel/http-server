<?php

declare(strict_types=1);

namespace SuperKernel\HttpServer\Attribute;

use Attribute;
use InvalidArgumentException;
use SuperKernel\ExceptionDispatcher\Attribute\ExceptionHandler;
use Throwable;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class HttpExceptionHandler extends ExceptionHandler
{
    /**
     * @param non-empty-string        $listener  The name of the Server listener whose exceptions it handles
     * @param class-string<Throwable> $exception
     */
    public function __construct(
        public string $listener = 'http',
        int           $priority = 0,
        string        $exception = Throwable::class,
    )
    {
        if ('' === $listener) {
            throw new InvalidArgumentException('HTTP exception-handler listener name must be non-empty.');
        }

        parent::__construct($exception, $priority);
    }
}

<?php

declare(strict_types=1);

namespace SuperKernel\HttpServer\Tests\Support;

use Psr\Container\ContainerExceptionInterface;
use ReflectionException;
use SuperKernel;
use SuperKernel\Contract\ExceptionDispatcherInterface;
use SuperKernel\Contract\StdoutLoggerInterface;
use SuperKernel\ExceptionDispatcher\Registry\ExceptionHandlerProvider;
use SuperKernel\Testing\TestContainer;

use function assert;

/**
 * Obtains the generic exception dispatcher that super-kernel/exception-dispatcher provides, over chosen handlers.
 */
final class GenericExceptionDispatcher
{
    /**
     * @throws ReflectionException         When the dispatcher's declaration cannot be collected
     * @throws ContainerExceptionInterface When the dispatcher cannot be created
     */
    public static function create(
        ExceptionHandlerProvider $handlers,
        StdoutLoggerInterface    $logger,
    ): ExceptionDispatcherInterface
    {
        $dispatcher = TestContainer::create([
            SuperKernel\ExceptionDispatcher\Provider\ExceptionDispatcherProvider::class,
        ], [
            ExceptionHandlerProvider::class => $handlers,
            StdoutLoggerInterface::class    => $logger,
        ])->get(ExceptionDispatcherInterface::class);

        assert($dispatcher instanceof ExceptionDispatcherInterface);

        return $dispatcher;
    }
}

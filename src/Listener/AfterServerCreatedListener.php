<?php

declare(strict_types=1);

namespace SuperKernel\HttpServer\Listener;

use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SuperKernel\Attribute\Listener;
use SuperKernel\Contract\ListenerInterface;
use SuperKernel\HttpServer\Callbacks\OnRequestCallback;
use SuperKernel\HttpServer\Exception\RequestCallbackRegistrationException;
use SuperKernel\HttpServer\Factory\HttpExceptionDispatcherFactory;
use SuperKernel\HttpServer\Request\SwooleRequestAdapter;
use SuperKernel\HttpServer\Response\SwooleResponseEmitter;
use SuperKernel\Server\Constants\Protocol;
use SuperKernel\Server\Event\AfterServerCreated;
use Swoole\Constant;
use Swoole\Server;
use Swoole\Server\Port as ServerPort;
use Throwable;

use function sprintf;

/** @internal Claims the request callback of every HTTP listener; discovered through #[Listener]. */
#[Listener]
final readonly class AfterServerCreatedListener implements ListenerInterface
{
    /**
     * The request pipeline is resolved through the container only when an HTTP listener is created, in the server's
     * process, never while listeners are collected.
     */
    public function __construct(private ContainerInterface $container)
    {
    }

    public function listen(): array
    {
        return [
            AfterServerCreated::class,
        ];
    }

    /** @psalm-param AfterServerCreated $event */
    public function process(object $event): void
    {
        $server = $event->server();
        $configuration = $event->configuration();
        $protocol = $configuration['protocol'] ?? Protocol::Raw;

        if (Protocol::Http !== $protocol && Protocol::WebSocket !== $protocol) {
            return;
        }

        if ($server instanceof Server || $server instanceof ServerPort) {
            $message = sprintf(
                'Unable to claim the HTTP request callback for the configured Swoole service "%s".',
                $configuration['name'],
            );

            try {
                $registered = null === $server->getCallback(Constant::EVENT_REQUEST)
                    && $server->on(
                        Constant::EVENT_REQUEST,
                        new OnRequestCallback(
                            $configuration,
                            $this->container->get(RequestHandlerInterface::class),
                            $this->container->get(SwooleRequestAdapter::class),
                            $this->container->get(SwooleResponseEmitter::class),
                            $this->container->get(HttpExceptionDispatcherFactory::class),
                        ),
                    );
            } catch (Throwable $throwable) {
                throw new RequestCallbackRegistrationException($message, 0, $throwable);
            }

            if (!$registered) {
                throw new RequestCallbackRegistrationException($message);
            }
        }
    }
}

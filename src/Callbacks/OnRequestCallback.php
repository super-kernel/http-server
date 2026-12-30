<?php

declare(strict_types=1);

namespace SuperKernel\HttpServer\Callbacks;

use Psr\Http\Server\RequestHandlerInterface;
use SuperKernel\Context\DiagnosticContext;
use SuperKernel\HttpMessage\Context\RequestContext;
use SuperKernel\HttpMessage\Context\ResponseContext;
use SuperKernel\HttpMessage\Response as PsrResponse;
use SuperKernel\HttpMessage\Uri;
use SuperKernel\HttpServer\Constants\RequestAttributeName;
use SuperKernel\HttpServer\Dispatcher\HttpExceptionDispatcher;
use SuperKernel\HttpServer\Factory\HttpExceptionDispatcherFactory;
use SuperKernel\HttpServer\Request\SwooleRequestAdapter;
use SuperKernel\HttpServer\Response\SwooleResponseEmitter;
use SuperKernel\Server\Config\SwooleServerConfigInterface;
use Swoole\Http\Request;
use Swoole\Http\Response;
use Throwable;

use function is_string;
use function strtoupper;
use function trim;

/**
 * @psalm-import-type ListenerConfiguration from SwooleServerConfigInterface
 *
 * @internal part of the request pipeline, not of the package's API
 */
final readonly class OnRequestCallback
{
    /** The OpenTelemetry attribute for the request method */
    private const string METHOD_FIELD = 'http.request.method';

    /** The OpenTelemetry attribute for the URI path */
    private const string PATH_FIELD = 'url.path';

    private HttpExceptionDispatcher $httpExceptionDispatcher;

    /**
     * @psalm-param ListenerConfiguration $configuration
     */
    public function __construct(
        private array                   $configuration,
        private RequestHandlerInterface $handler,
        private SwooleRequestAdapter    $requestAdapter,
        private SwooleResponseEmitter   $responseEmitter,
        HttpExceptionDispatcherFactory  $httpExceptionDispatcherFactory,
    )
    {
        $this->httpExceptionDispatcher = $httpExceptionDispatcherFactory->forListener($configuration['name']);
    }

    public function __invoke(Request $request, Response $response): void
    {
        $upgrade = ($request->header ?? [])['upgrade'] ?? null;

        if (is_string($upgrade) && '' !== trim($upgrade)) {
            return;
        }

        try {
            $initialResponse = new PsrResponse();

            try {
                $this->describe($request);
                ResponseContext::set($initialResponse);
                $requestContext = $this->requestAdapter->adapt($request)->withAttribute(
                    RequestAttributeName::Listener->value,
                    $this->configuration,
                );

                $requestContext = RequestContext::set($requestContext);
                $serverResponse = $this->handler->handle($requestContext);
            } catch (Throwable $throwable) {
                $serverResponse = $this->httpExceptionDispatcher->recover(
                    $throwable,
                    ResponseContext::has() ? ResponseContext::get() : $initialResponse,
                );
            }

            $this->responseEmitter->emit($serverResponse, $response);
        } finally {
            RequestContext::clear();
            ResponseContext::clear();
            DiagnosticContext::remove(self::METHOD_FIELD);
            DiagnosticContext::remove(self::PATH_FIELD);
        }
    }

    /**
     * Names the request in the diagnostic fields from its native request line, so that the log records of a request
     * that adaptation rejects name it too. The path is percent-encoded as the request URI is and leaves out the query
     * string, which may carry credentials.
     */
    private function describe(Request $request): void
    {
        $method = $request->server['request_method'] ?? null;
        $path = $request->server['request_uri'] ?? null;

        if (is_string($method) && '' !== $method) {
            DiagnosticContext::set(self::METHOD_FIELD, strtoupper($method));
        }

        if (is_string($path) && '' !== $path) {
            DiagnosticContext::set(self::PATH_FIELD, new Uri()->withPath($path)->getPath());
        }
    }
}

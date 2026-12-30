<?php

declare(strict_types=1);

namespace SuperKernel\HttpServer\Constants;

/**
 * Names the PSR server-request attributes that HTTP Server writes for applications to read.
 *
 * Every other request attribute that the package writes, such as the matched route, is internal to its pipeline.
 */
enum RequestAttributeName: string
{
    /** Carries Server's original listener configuration array; routing selects by its `name` field. */
    case Listener = 'super-kernel.server.listener';
}

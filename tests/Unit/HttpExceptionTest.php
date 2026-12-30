<?php

declare(strict_types=1);

namespace SuperKernel\HttpServer\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SuperKernel\HttpServer\Exception\HttpException;

final class HttpExceptionTest extends TestCase
{
    public function testCarriesTheFailureItReports(): void
    {
        $cause = new RuntimeException('Order 42 is missing.');
        $exception = new HttpException(404, 'Order not found', previous: $cause);

        self::assertSame(404, $exception->statusCode);
        self::assertSame('Order not found', $exception->getMessage());
        self::assertSame([], $exception->headers);
        self::assertSame($cause, $exception->getPrevious());
        self::assertNull(new HttpException(400, 'Bad Request')->getPrevious());
    }
}

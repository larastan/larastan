<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

use function error_reporting;
use function restore_error_handler;
use function restore_exception_handler;
use function set_error_handler;
use function set_exception_handler;

final class BootstrapTest extends TestCase
{
    /** @see https://github.com/larastan/larastan/issues/2439 */
    #[RunInSeparateProcess]
    public function testItRestoresErrorHandling(): void
    {
        $errorReporting   = error_reporting();
        $errorHandler     = static fn (): bool => false;
        $exceptionHandler = static function (): void {
        };

        set_error_handler($errorHandler);
        set_exception_handler($exceptionHandler);

        require __DIR__ . '/../../bootstrap.php';

        $currentErrorReporting   = error_reporting($errorReporting);
        $currentErrorHandler     = set_error_handler(null);
        $currentExceptionHandler = set_exception_handler(null);

        restore_error_handler();
        restore_error_handler();
        restore_exception_handler();
        restore_exception_handler();

        $this->assertSame($errorHandler, $currentErrorHandler);
        $this->assertSame($exceptionHandler, $currentExceptionHandler);
        $this->assertSame($errorReporting, $currentErrorReporting);
    }
}

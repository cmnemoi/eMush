<?php

declare(strict_types=1);

namespace Mush\Tests\unit\TestDoubles;

use PHPUnit\Framework\TestCase;

/** Gives access to PHPUnit stubs outside of a test. */
abstract class StubFactory extends TestCase
{
    public static function stub(string $class): object
    {
        return self::createStub($class);
    }
}

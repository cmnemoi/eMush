<?php

declare(strict_types=1);

namespace Mush\Tests\unit;

use Mush\Config;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ConfigTest extends TestCase
{
    /**
     * @dataProvider provideChannelIsReadFromOauthClientIdCases
     */
    public function testChannelIsReadFromOauthClientId(string $oauthClientId, string $expectedChannel): void
    {
        $config = new Config([
            'APP_NAME' => 'emush',
            'APP_ENV' => 'prod',
            'OTEL_EXPORTER_OTLP_ENDPOINT' => 'http://localhost:4318/v1/traces',
            'OAUTH_CLIENT_ID' => $oauthClientId,
            'OAUTH_SECRET_ID' => 'secret',
        ]);

        self::assertSame($expectedChannel, $config->channel);
    }

    public static function provideChannelIsReadFromOauthClientIdCases(): iterable
    {
        yield 'production' => ['emush_production@clients', 'production'];

        yield 'staging' => ['emush_staging@clients', 'staging'];

        yield 'dev' => ['emush_dev@clients', 'dev'];

        yield 'unknown format falls back to APP_ENV' => ['some-client', 'prod'];
    }
}

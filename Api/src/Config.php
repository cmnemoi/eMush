<?php

declare(strict_types=1);

namespace Mush;

final readonly class Config
{
    private const string DEV_ENV_NAME = 'dev';

    public string $appName;
    public string $appEnv;
    public string $channel;
    public string $otelExporterOltpEndpoint;
    public string $oauthClientId;
    public string $oauthClientSecret;

    public function __construct(array $environmentVariables)
    {
        $this->appName = $environmentVariables['APP_NAME'];
        $this->appEnv = $environmentVariables['APP_ENV'];
        $this->otelExporterOltpEndpoint = $environmentVariables['OTEL_EXPORTER_OTLP_ENDPOINT'];
        $this->oauthClientId = $environmentVariables['OAUTH_CLIENT_ID'];
        $this->oauthClientSecret = $environmentVariables['OAUTH_SECRET_ID'];
        $this->channel = $this->getChannelFromOauthClientId();
    }

    public function isAppOnDev(): bool
    {
        return $this->appEnv === self::DEV_ENV_NAME;
    }

    /**
     * Eternaltwin OAuth client ids have the form `<app>_<channel>@clients`, e.g. `emush_production@clients`.
     */
    private function getChannelFromOauthClientId(): string
    {
        if (preg_match('/_([^_@]+)@clients$/', $this->oauthClientId, $matches) === 1) {
            return $matches[1];
        }

        return $this->appEnv;
    }
}

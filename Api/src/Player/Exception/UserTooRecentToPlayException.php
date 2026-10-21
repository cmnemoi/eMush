<?php

declare(strict_types=1);

namespace Mush\Player\Exception;

final class UserTooRecentToPlayException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Temporary measure against malicious users: need to wait 24h to play.');
    }
}

<?php

declare(strict_types=1);

namespace Mush\Action\Exception;

final class ConcurrentActionException extends \RuntimeException
{
    public function __construct(\Throwable $previous)
    {
        parent::__construct('Could not execute action due to concurrent modification: try again.', 0, $previous);
    }
}

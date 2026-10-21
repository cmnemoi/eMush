<?php

declare(strict_types=1);

namespace Mush\Player\Exception;

final class DaedalusAlreadyFilledException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Cannot join a Daedalus already filled.');
    }
}

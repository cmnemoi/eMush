<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

class CanReachTarget extends ClassConstraint
{
    public string $message = 'Can not reach target.';
}

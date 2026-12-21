<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

class CanHaveDiseaseForCause extends ClassConstraint
{
    public string $message = 'No disease are available for this cause';
    public string $cause;
}

<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

final class CanLeaveRoomSafely extends ClassConstraint
{
    public string $message = 'cannot leave the room';
    public int $threshold;
}

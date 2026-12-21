<?php

declare(strict_types=1);

namespace Mush\Action\Validator;

/**
 * Raises a violation if the player is not in the expected places.
 *
 * @param array<string> $places list of places
 * @param bool          $isAt   if true, player must be at the place, if false, they must not be there (default: true)
 * @param bool          $target if true, it is verified for the target
 */
final class PlaceName extends ClassConstraint
{
    public string $message = 'place is not the expected one';
    public array $places;
    public bool $isAt = true;
    public bool $target = false;
}

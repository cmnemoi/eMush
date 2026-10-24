<?php

declare(strict_types=1);

namespace Mush\Player\Enum;

enum ComparisonOperatorEnum: string
{
    case GREATER_OR_EQUAL = 'gte';
    case LESS_OR_EQUAL = 'lte';
    case EQUAL = 'eq';

    public function toSql(): string
    {
        return match ($this) {
            self::GREATER_OR_EQUAL => '>=',
            self::LESS_OR_EQUAL => '<=',
            self::EQUAL => '=',
        };
    }
}

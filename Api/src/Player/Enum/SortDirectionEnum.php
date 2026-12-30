<?php

declare(strict_types=1);

namespace Mush\Player\Enum;

enum SortDirectionEnum: string
{
    case ASCENDING = 'asc';
    case DESCENDING = 'desc';

    public function toSql(): string
    {
        return match ($this) {
            self::ASCENDING => 'ASC',
            self::DESCENDING => 'DESC',
        };
    }
}

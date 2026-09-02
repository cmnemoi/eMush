<?php

declare(strict_types=1);

namespace Mush\MetaGame\Service;

interface AdminServiceInterface
{
    public function isGameInMaintenance(): bool;

    public function putGameInMaintenance(): void;

    public function removeGameFromMaintenance(): void;

    public function isAntiSpamActivated(): bool;

    public function activateAntiSpam(): void;

    public function deactivateAntiSpam(): void;
}

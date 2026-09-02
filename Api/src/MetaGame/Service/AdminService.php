<?php

declare(strict_types=1);

namespace Mush\MetaGame\Service;

use Symfony\Component\HttpKernel\KernelInterface;

final class AdminService implements AdminServiceInterface
{
    private const MAINTENANCE_FILE = '/var/maintenance.lock';
    private const ANTISPAM_FILE = '/var/antispam.lock';

    private KernelInterface $kernel;
    private string $maintenanceFile;
    private string $antiSpamFile;

    public function __construct(KernelInterface $kernel)
    {
        $this->kernel = $kernel;
        $this->maintenanceFile = $this->kernel->getProjectDir() . self::MAINTENANCE_FILE;
        $this->antiSpamFile = $this->kernel->getProjectDir() . self::ANTISPAM_FILE;
    }

    public function isGameInMaintenance(): bool
    {
        return file_exists($this->maintenanceFile);
    }

    public function putGameInMaintenance(): void
    {
        $handle = fopen($this->maintenanceFile, 'w');
        if (!$handle) {
            throw new \Exception('Failed to open maintenance file');
        }

        fclose($handle);
    }

    public function removeGameFromMaintenance(): void
    {
        unlink($this->maintenanceFile);
    }

    public function isAntiSpamActivated(): bool
    {
        return file_exists($this->antiSpamFile);
    }

    public function activateAntiSpam(): void
    {
        $handle = fopen($this->antiSpamFile, 'w');
        if (!$handle) {
            throw new \Exception('Failed to open antispam file');
        }

        fclose($handle);
    }

    public function deactivateAntiSpam(): void
    {
        unlink($this->antiSpamFile);
    }
}

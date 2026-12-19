<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\AppVersion;
use App\Infrastructure\Config\DevMode;
use App\Infrastructure\ValueObject\Identifier\UuidFactory;
use Symfony\Component\Asset\VersionStrategy\VersionStrategyInterface;

final readonly class AssetVersioningStrategy implements VersionStrategyInterface
{
    private const string FORMAT = '%s?%s';

    public function __construct(
        private DevMode $devMode,
        private UuidFactory $uuidFactory,
    ) {
    }

    public function getVersion(string $path): string
    {
        if (!$this->devMode->isEnabled()) {
            // Custom: append a short content hash so a rebuilt CSS/JS file gets a new URL.
            // Without it the URL only changes per release and browsers/CDN keep the old
            // file for a year (assets are served as immutable).
            $file = \dirname(__DIR__, 3).'/public/'.ltrim($path, '/');
            $hash = is_file($file) ? md5_file($file) : false;

            return false === $hash
                ? AppVersion::getSemanticVersion()
                : AppVersion::getSemanticVersion().'-'.substr($hash, 0, 8);
        }

        return $this->uuidFactory->random();
    }

    public function applyVersion(string $path): string
    {
        $versionized = \sprintf(self::FORMAT, ltrim($path, '/'), $this->getVersion($path));

        if ($path && '/' === $path[0]) {
            return '/'.$versionized;
        }

        return $versionized;
    }
}

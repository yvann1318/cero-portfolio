<?php

declare(strict_types=1);

namespace App\Image;

use Intervention\Image\ImageManager;

final class ImageProcessor
{
    private ImageManager $manager;

    public function __construct(private readonly string $uploadsPath)
    {
        $this->manager = ImageManager::gd();
    }

    public function process(string $sourcePath): string
    {
        $baseName = bin2hex(random_bytes(16));
        $filename = $baseName . '.webp';
        $thumbFilename = $baseName . '-thumb.webp';

        // GD décode en ~8,3 Mo par mégapixel : 25 Mpx (limite d'UploadValidator) demandent ~230 Mo.
        ini_set('memory_limit', '256M');

        $image = $this->manager->read($sourcePath);

        // Miniature tirée de la version déjà réduite : jamais deux copies pleine résolution en mémoire.
        $image->scaleDown(width: 2000);
        $image->toWebp(quality: 82)->save($this->uploadsPath . '/' . $filename);

        $image->scaleDown(width: 600);
        $image->toWebp(quality: 78)->save($this->uploadsPath . '/' . $thumbFilename);

        return $filename;
    }
}

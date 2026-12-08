<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\UploadValidator;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class UploadValidatorTest extends TestCase
{
    private const MAX_SIZE = 8 * 1024 * 1024;

    /** @var string[] */
    private array $files = [];

    protected function tearDown(): void
    {
        array_map('unlink', $this->files);
    }

    public function testAcceptsARealImage(): void
    {
        $file = $this->file(self::png(800, 600));

        self::assertSame($file, (new UploadValidator())->validate($file, 1024, UPLOAD_ERR_OK));
    }

    public function testRejectsPhpCodeDisguisedAsAnImage(): void
    {
        // Le contenu réel compte (magic bytes), pas le nom ni l'extension annoncés par le navigateur.
        $this->expectRejection('Type de fichier non autorisé', '<?php system($_GET["c"]);');
    }

    public function testRejectsSvg(): void
    {
        // Un SVG peut embarquer du JavaScript : refusé même s'il s'agit bien d'une image.
        $this->expectRejection('Type de fichier non autorisé', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    }

    public function testRejectsAnImageThatWouldExhaustMemory(): void
    {
        // Petit fichier, dimensions énormes : le décoder ferait exploser la mémoire du serveur.
        $this->expectRejection('25 mégapixels', self::png(5000, 5001));
    }

    public function testAcceptsAnImageExactlyAtThePixelLimit(): void
    {
        $file = $this->file(self::png(5000, 5000));

        self::assertSame($file, (new UploadValidator())->validate($file, 1024, UPLOAD_ERR_OK));
    }

    public function testRejectsATooHeavyFile(): void
    {
        $this->expectRejection('8 Mo', self::png(10, 10), self::MAX_SIZE + 1);
    }

    public function testRejectsAFileOverTheServerLimit(): void
    {
        $this->expectRejection('8 Mo', self::png(10, 10), 1024, UPLOAD_ERR_INI_SIZE);
    }

    public function testRejectsAnInterruptedUpload(): void
    {
        $this->expectRejection('Échec du téléversement', self::png(10, 10), 1024, UPLOAD_ERR_PARTIAL);
    }

    private function expectRejection(string $message, string $content, int $size = 1024, int $error = UPLOAD_ERR_OK): void
    {
        $file = $this->file($content);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        (new UploadValidator())->validate($file, $size, $error);
    }

    private function file(string $content): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'upload-test-');
        file_put_contents($path, $content);
        $this->files[] = $path;

        return $path;
    }

    // En-tête PNG minimal (signature + bloc IHDR + fin) : ce que lisent finfo (type réel) et getimagesize (dimensions).
    private static function png(int $width, int $height): string
    {
        $ihdr = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            . pack('N', 13) . 'IHDR' . $ihdr . pack('N', crc32('IHDR' . $ihdr))
            . pack('N', 0) . 'IEND' . pack('N', crc32('IEND'));
    }
}

<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Env;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Checks that a machine is installed correctly. */
final class SetupTest extends TestCase
{
    /** The tests below replace the settings, so load the real ones again. */
    protected function tearDown(): void
    {
        require dirname(__DIR__) . '/app/bootstrap.php';
    }

    public function testLibrariesWork(): void
    {
        $pdf = new Dompdf();
        $pdf->loadHtml('<p>Test</p>');
        $pdf->render();
        self::assertStringStartsWith('%PDF', (string) $pdf->output());

        $file = (string) tempnam(sys_get_temp_dir(), 'xlsx');
        try {
            (new Xlsx(new Spreadsheet()))->save($file);
            self::assertStringStartsWith('PK', (string) file_get_contents($file));
        } finally {
            unlink($file);
        }

        self::assertTrue(class_exists(PHPMailer::class));
    }

    public function testEnvReadsValues(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($file, "# comment\r\nA=1\r\nB=\"two words\"\r\nC=p#ss=word\r\nD=\r\n");
        try {
            Env::load($file);
        } finally {
            unlink($file);
        }

        self::assertSame('1', Env::get('A'));
        self::assertSame('two words', Env::get('B'));
        self::assertSame('p#ss=word', Env::get('C'));
        self::assertSame('', Env::get('D', 'default'));
        self::assertSame('default', Env::get('MISSING', 'default'));
    }

    public function testMissingEnvFileIsReported(): void
    {
        $this->expectException(RuntimeException::class);
        Env::load(__DIR__ . '/no-such-file');
    }
}

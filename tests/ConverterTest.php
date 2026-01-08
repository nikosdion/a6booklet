<?php
/**
 * @package   a6booklet
 * @copyright Copyright (c)2026 Nicholas K. Dionysopoulos
 * @license   GNU General Public License version 3, or later
 */

namespace Dionysopoulos\A6Booklet\Tests;

use Dionysopoulos\A6Booklet\Converter;
use PHPUnit\Framework\TestCase;
use TCPDF;

/**
 * Class for testing the functionality of the Converter class, specifically
 * the creation of PDF booklets from input PDF files.
 *
 * @since  1.0.0
 */
class ConverterTest extends TestCase
{
	private string $tempDir;

	/**
	 * Tests the creation of a booklet from a 16-page A6 PDF document.
	 * Verifies that the resulting file exists and has the expected number of A4 booklet pages.
	 *
	 * @return  void
	 * @since   1.0.0
	 */
	public function testCreateBookletWith16Pages(): void
	{
		$inputPdf = $this->tempDir . '/input.pdf';
		$this->createSampleA6Pdf($inputPdf, 16);

		$converter = new Converter();
		$converter->createBooklet($inputPdf);

		$expectedOutput = $this->tempDir . '/input_A4_booklet.pdf';
		$this->assertFileExists($expectedOutput);

		$fpdi      = new \setasign\Fpdi\Tcpdf\Fpdi();
		$pageCount = $fpdi->setSourceFile($expectedOutput);
		$this->assertEquals(4, $pageCount);
	}

	/**
	 * Tests the booklet creation process from a 9-page input PDF.
	 * Verifies that the output booklet PDF exists and consists of the expected
	 * number of A4 pages after converting 9 input pages into a properly formatted booklet.
	 *
	 * @return  void
	 * @since   1.0.0
	 */
	public function testCreateBookletWith9Pages(): void
	{
		$inputPdf = $this->tempDir . '/input.pdf';
		$this->createSampleA6Pdf($inputPdf, 9);

		$converter = new Converter();
		$converter->createBooklet($inputPdf);

		$expectedOutput = $this->tempDir . '/input_A4_booklet.pdf';
		$this->assertFileExists($expectedOutput);

		$fpdi      = new \setasign\Fpdi\Tcpdf\Fpdi();
		$pageCount = $fpdi->setSourceFile($expectedOutput);
		$this->assertEquals(4, $pageCount); // 9 pages -> 16 pages booklet -> 4 A4 pages.
	}

	/**
	 * Initialises the temporary directory for tests by creating a unique directory path
	 * within the system's temporary directory.
	 *
	 * @return  void
	 * @since   1.0.0
	 */
	protected function setUp(): void
	{
		$this->tempDir = sys_get_temp_dir() . '/a6booklet_tests_' . uniqid();
		mkdir($this->tempDir);
	}

	/**
	 * Cleans up after tests by removing the temporary directory created during setup.
	 *
	 * @return  void
	 * @since   1.0.0
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempDir);
	}

	/**
	 * Recursively removes a directory and all of its contents.
	 *
	 * @param   string  $dir  The path of the directory to be removed.
	 *
	 * @return  void
	 * @since   1.0.0
	 */
	private function removeDirectory(string $dir): void
	{
		if (!is_dir($dir))
		{
			return;
		}

		$iterator = new \DirectoryIterator($dir);

		foreach ($iterator as $fileInfo)
		{
			if ($fileInfo->isDot())
			{
				continue;
			}

			if ($fileInfo->isDir())
			{
				$this->removeDirectory($fileInfo->getPathname());

				continue;
			}

			unlink($fileInfo->getPathname());
		}

		rmdir($dir);
	}

	/**
	 * Creates an A6-sized PDF with the specified number of pages, where each page displays its page number.
	 *
	 * @param   string  $path   The file path where the generated PDF will be saved.
	 * @param   int     $pages  The number of pages to include in the PDF.
	 *
	 * @return  void
	 * @since   1.0.0
	 */
	private function createSampleA6Pdf(string $path, int $pages): void
	{
		// A6: 105 x 148 mm
		$pdf = new TCPDF('P', 'mm', 'A6');
		$pdf->SetMargins(0, 0, 0);
		$pdf->SetAutoPageBreak(false);
		$pdf->setPrintHeader(false);
		$pdf->setPrintFooter(false);

		for ($i = 1; $i <= $pages; $i++)
		{
			$pdf->AddPage();
			$pdf->SetFont('helvetica', 'B', 40);
			$pdf->Cell(0, 148, (string) $i, 0, 1, 'C', 0, '', 1);
		}

		$pdf->Output($path, 'F');
	}

	/**
	 * Test that the page numbering follows the booklet requirements:
	 * 1. Page 1 & 2 are front cover (1 outer, 2 inner)
	 * 2. Page 3 is the first content page
	 * 3. Page flipping is along the long side of A4
	 *
	 * @return  void
	 * @since   1.1.0
	 */
	public function testPageOrderingFor8Pages(): void
	{
		$converter = new Converter();
		$N = 8;
		$s = 1;

		// Front side
		$this->assertEquals(8, $this->callGetPageNumber($converter, $N, $s, 'front', 'TL'), 'Front TL should be 8');
		$this->assertEquals(1, $this->callGetPageNumber($converter, $N, $s, 'front', 'TR'), 'Front TR should be 1');
		$this->assertEquals(6, $this->callGetPageNumber($converter, $N, $s, 'front', 'BL'), 'Front BL should be 6');
		$this->assertEquals(3, $this->callGetPageNumber($converter, $N, $s, 'front', 'BR'), 'Front BR should be 3');

		$this->assertEquals(2, $this->callGetPageNumber($converter, $N, $s, 'back', 'TL'), 'Back TL (behind Front TR=1) should be 2');
		$this->assertEquals(7, $this->callGetPageNumber($converter, $N, $s, 'back', 'TR'), 'Back TR (behind Front TL=8) should be 7');
		$this->assertEquals(4, $this->callGetPageNumber($converter, $N, $s, 'back', 'BL'), 'Back BL (behind Front TR=3) should be 4');
		$this->assertEquals(5, $this->callGetPageNumber($converter, $N, $s, 'back', 'BR'), 'Back BR (behind Front TL=6) should be 5');
	}

	/**
	 * Test that the page numbering follows the booklet requirements for 16 pages (2 sheets).
	 *
	 * @return  void
	 * @since   1.1.0
	 */
	public function testPageOrderingFor16Pages(): void
	{
		$converter = new Converter();
		$N         = 16;

		// Sheet 1 (Outermost strips)
		$s = 1;
		$this->assertEquals(16, $this->callGetPageNumber($converter, $N, $s, 'front', 'TL'));
		$this->assertEquals(1, $this->callGetPageNumber($converter, $N, $s, 'front', 'TR'));
		$this->assertEquals(14, $this->callGetPageNumber($converter, $N, $s, 'front', 'BL'));
		$this->assertEquals(3, $this->callGetPageNumber($converter, $N, $s, 'front', 'BR'));

		$this->assertEquals(2, $this->callGetPageNumber($converter, $N, $s, 'back', 'TL'));
		$this->assertEquals(15, $this->callGetPageNumber($converter, $N, $s, 'back', 'TR'));
		$this->assertEquals(4, $this->callGetPageNumber($converter, $N, $s, 'back', 'BL'));
		$this->assertEquals(13, $this->callGetPageNumber($converter, $N, $s, 'back', 'BR'));

		// Sheet 2 (Innermost strips)
		$s = 2;
		$this->assertEquals(12, $this->callGetPageNumber($converter, $N, $s, 'front', 'TL'));
		$this->assertEquals(5, $this->callGetPageNumber($converter, $N, $s, 'front', 'TR'));
		$this->assertEquals(10, $this->callGetPageNumber($converter, $N, $s, 'front', 'BL'));
		$this->assertEquals(7, $this->callGetPageNumber($converter, $N, $s, 'front', 'BR'));

		$this->assertEquals(6, $this->callGetPageNumber($converter, $N, $s, 'back', 'TL'));
		$this->assertEquals(11, $this->callGetPageNumber($converter, $N, $s, 'back', 'TR'));
		$this->assertEquals(8, $this->callGetPageNumber($converter, $N, $s, 'back', 'BL'));
		$this->assertEquals(9, $this->callGetPageNumber($converter, $N, $s, 'back', 'BR'));
	}

	/**
	 * Helper method to call the private getPageNumber method.
	 */
	private function callGetPageNumber(Converter $converter, int $N, int $s, string $side, string $pos): int
	{
		$method = new \ReflectionMethod(Converter::class, 'getPageNumber');

		return $method->invoke($converter, $N, $s, $side, $pos);
	}
}

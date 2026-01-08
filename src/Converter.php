<?php
/**
 * @package   a6booklet
 * @copyright Copyright (c)2026 Nicholas K. Dionysopoulos
 * @license   GNU General Public License version 3, or later
 */

namespace Dionysopoulos\A6Booklet;

use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use setasign\Fpdi\PdfParser\Filter\FilterException;
use setasign\Fpdi\PdfParser\PdfParserException;
use setasign\Fpdi\PdfParser\Type\PdfTypeException;
use setasign\Fpdi\PdfReader\PdfReaderException;
use setasign\Fpdi\Tcpdf\Fpdi;

/**
 * The Converter class provides functionality to transform PDF files into a booklet-style format,
 * suitable for A4 paper size in landscape mode. It arranges pages in A6 format and ensures proper
 * sequencing for printing and folding.
 *
 * @since  1.0.0
 */
class Converter
{
	private int $sourcePageCount = 0;

	/**
	 * Creates a booklet-style PDF from an input PDF file. The booklet is formatted for A4 paper size in landscape mode
	 * and uses pages arranged in A6 format. If an output file is not specified, it generates the filename by appending
	 * "_A4_booklet" to the input filename.
	 *
	 * @param   string       $inputPdf   The path to the input PDF file.
	 * @param   string|null  $outputPdf  The optional path to the output PDF file. If null, a default output filename
	 *                                   is generated.
	 *
	 * @return  void
	 * @since   1.0.0
	 */
	public function createBooklet(string $inputPdf, ?string $outputPdf = null): void
	{
		if ($outputPdf === null)
		{
			$info    = pathinfo($inputPdf);
			$dirname = $info['dirname'] ?? '';

			if ($dirname === '.')
			{
				$dirname = '';
			}

			if ($dirname !== '')
			{
				$dirname .= DIRECTORY_SEPARATOR;
			}

			$outputPdf = $dirname . $info['filename'] . '_A4_booklet.pdf';
		}

		$fpdi = new Fpdi('L', 'mm', 'A4');
		$fpdi->setPrintHeader(false);
		$fpdi->setPrintFooter(false);
		$fpdi->SetMargins(0, 0, 0);
		$fpdi->SetAutoPageBreak(false);

		$this->sourcePageCount = $fpdi->setSourceFile($inputPdf);

		// The booklet should have a multiple of 8 pages.
		$totalBookletPages = (int) (ceil($this->sourcePageCount / 8) * 8);
		$sheets            = $totalBookletPages / 8;

		for ($s = 1; $s <= $sheets; $s++)
		{
			// Front page of the sheet
			$fpdi->AddPage();
			$this->importA6Page($fpdi, $this->getPageNumber($totalBookletPages, $s, 'front', 'TL'), 0, 0);
			$this->importA6Page($fpdi, $this->getPageNumber($totalBookletPages, $s, 'front', 'TR'), 148.5, 0);
			$this->importA6Page($fpdi, $this->getPageNumber($totalBookletPages, $s, 'front', 'BL'), 0, 105);
			$this->importA6Page($fpdi, $this->getPageNumber($totalBookletPages, $s, 'front', 'BR'), 148.5, 105);
			$this->drawSeparatorLines($fpdi);

			// Back page of the sheet
			$fpdi->AddPage();
			$this->importA6Page($fpdi, $this->getPageNumber($totalBookletPages, $s, 'back', 'TL'), 0, 0);
			$this->importA6Page($fpdi, $this->getPageNumber($totalBookletPages, $s, 'back', 'TR'), 148.5, 0);
			$this->importA6Page($fpdi, $this->getPageNumber($totalBookletPages, $s, 'back', 'BL'), 0, 105);
			$this->importA6Page($fpdi, $this->getPageNumber($totalBookletPages, $s, 'back', 'BR'), 148.5, 105);
			$this->drawSeparatorLines($fpdi);
		}

		$fpdi->Output($outputPdf, 'F');
	}

	/**
	 * Draws thin medium gray lines separating the A6 pages on the A4 sheet.
	 *
	 * @param   Fpdi  $fpdi  An instance of the FPDI class.
	 *
	 * @return  void
	 * @since   1.1.0
	 */
	private function drawSeparatorLines(Fpdi $fpdi): void
	{
		$fpdi->SetDrawColor(128, 128, 128);
		$fpdi->SetLineWidth(0.1);

		// Horizontal line
		$fpdi->Line(0, 105, 297, 105);

		// Vertical line
		$fpdi->Line(148.5, 0, 148.5, 210);
	}

	/**
	 * Calculates the page number based on the given total number of pages, sheet number, side, and position.
	 *
	 * @param   int     $N     The total number of pages.
	 * @param   int     $s     The sheet number.
	 * @param   string  $side  The side of the sheet ('front' or 'back').
	 * @param   string  $pos   The position on the sheet ('TL', 'TR', 'BL', 'BR').
	 *
	 * @return  int  The calculated page number.
	 * @since   1.0.0
	 */
	private function getPageNumber(int $N, int $s, string $side, string $pos): int
	{
		if ($side === 'front')
		{
			return match ($pos)
			{
				'TL' => $N - 4 * ($s - 1),
				'TR' => 4 * $s - 3,
				'BL' => $N - 4 * ($s - 1) - 2,
				'BR' => 4 * $s - 1,
			};
		}
		else
		{
			return match ($pos)
			{
				'TL' => 4 * $s - 2,
				'TR' => $N - 4 * ($s - 1) - 1,
				'BL' => 4 * $s,
				'BR' => $N - 4 * ($s - 1) - 3,
			};
		}
	}

	/**
	 * Imports a specific page from the source document and transforms it for placement within the target document.
	 *
	 * @param   Fpdi   $fpdi    An instance of the FPDI class for PDF manipulation.
	 * @param   int    $pageNo  The page number in the source document to import.
	 * @param   float  $x       The x-coordinate for positioning the imported page.
	 * @param   float  $y       The y-coordinate for positioning the imported page.
	 *
	 * @return  void
	 * @throws  CrossReferenceException
	 * @throws  FilterException
	 * @throws  PdfParserException
	 * @throws  PdfTypeException
	 * @throws  PdfReaderException
	 * @since   1.0.0
	 */
	private function importA6Page(Fpdi $fpdi, int $pageNo, float $x, float $y): void
	{
		if ($pageNo > 0 && $pageNo <= $this->sourcePageCount)
		{
			$tplIdx = $fpdi->importPage($pageNo);
			$fpdi->StartTransform();
			$fpdi->Rotate(-90, $x + 148.5, $y);
			$fpdi->useTemplate($tplIdx, $x + 148.5, $y, 105, 148.5);
			$fpdi->StopTransform();
		}
	}
}

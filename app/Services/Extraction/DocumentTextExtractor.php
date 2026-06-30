<?php

namespace App\Services\Extraction;

use ErrorException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\IOFactory;
use RuntimeException;
use Smalot\PdfParser\Parser as PdfParser;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Converts an uploaded PDF or DOCX into a normalized text string.
 *
 * PDF strategy:
 *   1. Try smalot/pdfparser first — fast, pure PHP, works for ~90% of PDFs.
 *   2. On failure (most often "regular expression is too large" caused by
 *      pdfparser building regex patterns from PDF binary content), fall back
 *      to the `pdftotext` system binary from poppler-utils.
 *
 * poppler-utils is the industry standard PDF text extractor — fast, robust,
 * handles malformed PDFs that pure-PHP parsers choke on.
 */
class DocumentTextExtractor
{
    /**
     * Below this many usable characters, we assume the PDF is image-only
     * (scanned) and needs OCR, which we don't support yet.
     */
    private const MIN_USABLE_CHARS = 200;

    /**
     * @throws RuntimeException
     */
    public function fromUpload(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        $text = match ($extension) {
            'pdf'         => $this->fromPdf($path),
            'doc', 'docx' => $this->fromWord($path),
            default       => throw new RuntimeException("Tipo de archivo no compatible: {$extension}")
        };

        $normalized = $this->normalize($text);

        if (mb_strlen($normalized) < self::MIN_USABLE_CHARS) {
            throw new RuntimeException(
                'No se pudo extraer texto utilizable de este documento. ' .
                    'Puede ser un PDF de imagen escaneada (requiere OCR), estar protegido con contraseña o estar dañado.'
            );
        }

        return $normalized;
    }

    private function fromPdf(string $path): string
    {
        // Try pure-PHP parser first.
        try {
            return $this->parseWithSmalot($path);
        } catch (Throwable $smalotError) {
            Log::info('smalot/pdfparser failed, falling back to pdftotext', [
                'error' => $smalotError->getMessage(),
                'path'  => $path,
            ]);
        }

        // Fall back to pdftotext (poppler-utils).
        try {
            return $this->parseWithPdfToText($path);
        } catch (Throwable $popplerError) {
            throw new RuntimeException(
                'No se pudo extraer texto del PDF. Tanto smalot/pdfparser como pdftotext fallaron. ' .
                    'El archivo puede estar dañado, cifrado o contener únicamente imágenes escaneadas. ' .
                    'Error de pdftotext: ' . $popplerError->getMessage(),
                previous: $popplerError,
            );
        }
    }

    /**
     * Parse a PDF with smalot/pdfparser, converting PHP warnings into
     * exceptions so PCRE failures don't escape as fatal errors.
     */
    private function parseWithSmalot(string $path): string
    {
        set_error_handler(function (int $severity, string $message, string $file, int $line) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        }, E_WARNING | E_NOTICE);

        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($path);

            return $pdf->getText();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Run the `pdftotext` command from poppler-utils.
     *
     * Args:
     *   -layout : preserve layout (better for tabular policy data)
     *   -nopgbrk: don't insert form feeds between pages
     *   -enc UTF-8: force UTF-8 output (Spanish accents)
     *   -      : write to stdout instead of a file
     */
    private function parseWithPdfToText(string $path): string
    {
        $process = new Process([
            'pdftotext',
            '-layout',
            '-nopgbrk',
            '-enc',
            'UTF-8',
            $path,
            '-',
        ]);
        $process->setTimeout(30); // seconds

        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(
                'pdftotext falló: ' . trim($process->getErrorOutput() ?: $process->getOutput())
            );
        }

        return $process->getOutput();
    }

    private function fromWord(string $path): string
    {
        try {
            $phpWord = IOFactory::load($path);
        } catch (Throwable $e) {
            throw new RuntimeException(
                'No se pudo analizar el documento de Word: ' . $e->getMessage(),
                previous: $e,
            );
        }

        $text = '';

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (method_exists($element, 'getText')) {
                    $text .= $element->getText() . "\n";
                }

                if ($element instanceof Table) {
                    $text .= $this->extractTableText($element);
                }
            }
        }

        return $text;
    }

    private function extractTableText(Table $table): string
    {
        $text = '';

        foreach ($table->getRows() as $row) {
            foreach ($row->getCells() as $cell) {
                foreach ($cell->getElements() as $cellElement) {
                    if (method_exists($cellElement, 'getText')) {
                        $text .= $cellElement->getText() . ' ';
                    }
                }
            }
            $text .= "\n";
        }

        return $text;
    }

    private function normalize(string $text): string
    {
        // Strip control characters except common whitespace.
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);

        // Collapse whitespace runs.
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim($text);
    }
}

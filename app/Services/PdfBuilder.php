<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Pembuat PDF sederhana tanpa dependency eksternal.
 * Mendukung banyak halaman, teks, garis, kotak, dan footer.
 */
class PdfBuilder
{
    public const WIDTH = 595;

    public const HEIGHT = 842;

    public const LEFT = 42;

    public const RIGHT = 553;

    public const BOTTOM = 58;

    public float $y = 800;

    /**
     * @var array<int, string>
     */
    private array $pages = [];

    private ?string $footerLeft = null;

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->y = 800;
    }

    /**
     * Pastikan masih ada ruang; jika tidak, buat halaman baru dan gambar header lanjutan.
     */
    public function ensureSpace(float $required, ?callable $continuationHeader = null): void
    {
        if ($this->y - $required >= self::BOTTOM) {
            return;
        }

        $this->addPage();

        if ($continuationHeader !== null) {
            $continuationHeader($this);
        }
    }

    public function text(
        float $x,
        float $y,
        float $size,
        string $value,
        bool $bold = false,
        string $color = '0 0 0',
    ): void {
        $this->append($this->textCommand($x, $y, $size, $value, $bold, $color));
    }

    public function textRight(
        float $rightX,
        float $y,
        float $size,
        string $value,
        bool $bold = false,
        string $color = '0 0 0',
    ): void {
        $width = strlen(Str::ascii($value)) * $size * ($bold ? 0.56 : 0.5);
        $this->text($rightX - $width, $y, $size, $value, $bold, $color);
    }

    public function line(
        float $x1,
        float $y1,
        float $x2,
        float $y2,
        string $color = '0.82 0.82 0.84',
    ): void {
        $this->append("0.7 w\n{$color} RG\n{$x1} {$y1} m {$x2} {$y2} l S\n");
    }

    public function rect(float $x, float $y, float $width, float $height, string $color): void
    {
        $this->append("{$color} rg\n{$x} {$y} {$width} {$height} re f\n");
    }

    /**
     * @return array<int, string>
     */
    public function wrap(?string $value, int $length = 95): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [];
        }

        $lines = [];

        foreach (preg_split('/\r\n|\r|\n/', Str::ascii($value)) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                $lines[] = '';

                continue;
            }

            foreach (str_split($paragraph, $length) ?: [''] as $chunk) {
                $lines[] = $chunk;
            }
        }

        return $lines;
    }

    public function withFooter(string $left): void
    {
        $this->footerLeft = $left;
    }

    public function generate(): string
    {
        $pageCount = count($this->pages);
        $fontRegularId = 3 + $pageCount;
        $fontBoldId = 4 + $pageCount;
        $firstContentId = 5 + $pageCount;

        $objects = [];
        $kids = [];

        for ($index = 0; $index < $pageCount; $index++) {
            $kids[] = (3 + $index).' 0 R';
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        $objects[$fontRegularId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[$fontBoldId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        foreach ($this->pages as $index => $stream) {
            $pageId = 3 + $index;
            $contentId = $firstContentId + $index;

            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::WIDTH.' '.self::HEIGHT.'] '
                .'/Resources << /Font << /F1 '.$fontRegularId.' 0 R /F2 '.$fontBoldId.' 0 R >> >> '
                .'/Contents '.$contentId.' 0 R >>';

            $footer = '';

            if ($this->footerLeft !== null) {
                $footer .= "0.82 0.82 0.84 RG\n0.7 w\n42 54 m 553 54 l S\n";
                $footer .= $this->textCommand(42, 40, 8, $this->footerLeft, false, '0.45 0.45 0.48');
                $footer .= $this->textRightCommand(
                    553,
                    40,
                    8,
                    'Halaman '.($index + 1).' dari '.$pageCount,
                    false,
                    '0.45 0.45 0.48',
                );
            }

            $content = $stream.$footer;
            $objects[$contentId] = '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream';
        }

        ksort($objects);
        $maxId = max(array_keys($objects));
        $pdf = "%PDF-1.4\n";
        $offsets = [];

        for ($id = 1; $id <= $maxId; $id++) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$objects[$id]."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".($maxId + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($id = 1; $id <= $maxId; $id++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$id])."\n";
        }

        $pdf .= "trailer\n<< /Size ".($maxId + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function append(string $command): void
    {
        $index = count($this->pages) - 1;
        $this->pages[$index] .= $command;
    }

    private function textCommand(
        float $x,
        float $y,
        float $size,
        string $value,
        bool $bold,
        string $color,
    ): string {
        $font = $bold ? 'F2' : 'F1';
        $escaped = $this->escape(Str::ascii($value));

        return "BT\n{$color} rg\n/{$font} {$size} Tf\n1 0 0 1 {$x} {$y} Tm\n({$escaped}) Tj\nET\n";
    }

    private function textRightCommand(
        float $rightX,
        float $y,
        float $size,
        string $value,
        bool $bold,
        string $color,
    ): string {
        $width = strlen(Str::ascii($value)) * $size * ($bold ? 0.56 : 0.5);

        return $this->textCommand($rightX - $width, $y, $size, $value, $bold, $color);
    }

    private function escape(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }
}

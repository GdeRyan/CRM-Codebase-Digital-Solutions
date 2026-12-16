<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Str;

/**
 * Service pembuat PDF invoice sederhana tanpa dependency eksternal.
 */
class InvoicePdfService
{
    public function generate(Invoice $invoice): string
    {
        $invoice->loadMissing(['contract.company', 'contract.project', 'milestone']);

        $contract = $invoice->contract;
        $company = $contract?->company;
        $project = $contract?->project;
        $effective = $invoice->effectiveStatus();

        $stream = '';
        $navy = '0.078 0.129 0.239';
        $amber = '0.988 0.639 0.067';
        $gray = '0.45 0.45 0.48';
        $black = '0.08 0.08 0.09';

        // Header background.
        $stream .= $this->rect(0, 742, 595, 100, $navy);
        $stream .= $this->rect(0, 738, 595, 4, $amber);
        $stream .= $this->text(42, 796, 26, 'INVOICE', true, '1 1 1');
        $stream .= $this->text(42, 772, 11, $invoice->invoice_number, false, '0.9 0.9 0.9');
        $stream .= $this->text(400, 796, 11, 'STATUS: '.$effective->label(), true, '1 1 1');
        $stream .= $this->text(400, 776, 10, 'Tanggal: '.$invoice->issue_date?->format('d-m-Y'), false, '0.9 0.9 0.9');

        $y = 700;

        $stream .= $this->text(42, $y, 9, 'DITAGIHKAN KEPADA', true, $gray);
        $stream .= $this->text(300, $y, 9, 'DETAIL DOKUMEN', true, $gray);
        $y -= 18;
        $stream .= $this->text(42, $y, 13, $company?->name ?? '-', true, $black);
        $stream .= $this->text(300, $y, 11, 'Kontrak: '.($contract?->contract_number ?? '-'), false, $black);
        $y -= 16;

        if ($company?->address) {
            $stream .= $this->text(42, $y, 10, $company->address, false, $gray);
        }
        $stream .= $this->text(300, $y, 10, 'Proyek: '.($project?->name ?? '-'), false, $black);
        $y -= 15;

        $contact = collect([$company?->phone, $company?->email])->filter()->implode(' · ');
        if ($contact !== '') {
            $stream .= $this->text(42, $y, 10, $contact, false, $gray);
        }
        $stream .= $this->text(300, $y, 10, 'Jatuh Tempo: '.($invoice->due_date?->format('d-m-Y') ?? '-'), false, $black);
        $y -= 15;

        if ($invoice->milestone) {
            $stream .= $this->text(300, $y, 10, 'Milestone: '.$invoice->milestone->title, false, $black);
        }
        $y -= 32;

        // Table header.
        $stream .= $this->rect(42, $y - 6, 511, 26, '0.92 0.92 0.93');
        $stream .= $this->text(52, $y + 2, 10, 'DESKRIPSI', true, $navy);
        $stream .= $this->text(430, $y + 2, 10, 'NOMINAL', true, $navy);
        $y -= 32;

        $description = $invoice->milestone?->title
            ? 'Termin: '.$invoice->milestone->title
            : 'Tagihan Proyek: '.($project?->name ?? '-');

        $stream .= $this->text(52, $y, 11, $description, false, $black);
        $stream .= $this->text(430, $y, 11, $this->money((float) $invoice->amount), false, $black);
        $y -= 18;
        $stream .= $this->text(52, $y, 9, 'Kontrak '.($contract?->contract_number ?? '-'), false, $gray);
        $stream .= $this->line(42, $y - 14, 553, $y - 14, '0.82 0.82 0.84');
        $y -= 36;

        $stream .= $this->text(400, $y, 10, 'TOTAL', true, $gray);
        $stream .= $this->text(430, $y - 18, 15, $this->money((float) $invoice->amount), true, $navy);
        $y -= 60;

        if ($invoice->notes) {
            $stream .= $this->text(42, $y, 9, 'CATATAN', true, $gray);
            $y -= 16;
            foreach ($this->wrap(Str::ascii($invoice->notes), 95) as $line) {
                $stream .= $this->text(42, $y, 10, $line, false, $black);
                $y -= 14;
            }
            $y -= 12;
        }

        if ($invoice->paid_at) {
            $stream .= $this->text(42, $y, 10, 'Dibayar/Lunas pada: '.$invoice->paid_at->format('d-m-Y H:i'), false, $gray);
        }

        $stream .= $this->line(42, 58, 553, 58, '0.82 0.82 0.84');
        $stream .= $this->text(42, 42, 9, 'Dokumen ini dibuat otomatis oleh Codebase CRM.', false, $gray);
        $stream .= $this->text(430, 42, 9, $invoice->invoice_number, false, $gray);

        return $this->buildPdf($stream);
    }

    private function text(
        float $x,
        float $y,
        float $size,
        string $value,
        bool $bold = false,
        string $color = '0 0 0',
    ): string {
        $font = $bold ? 'F2' : 'F1';
        $escaped = $this->escape(Str::ascii($value));

        return "BT\n{$color} rg\n/{$font} {$size} Tf\n1 0 0 1 {$x} {$y} Tm\n({$escaped}) Tj\nET\n";
    }

    private function line(
        float $x1,
        float $y1,
        float $x2,
        float $y2,
        string $color = '0 0 0',
    ): string {
        return "0.7 w\n{$color} RG\n{$x1} {$y1} m {$x2} {$y2} l S\n";
    }

    private function rect(float $x, float $y, float $width, float $height, string $color): string
    {
        return "{$color} rg\n{$x} {$y} {$width} {$height} re f\n";
    }

    private function escape(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }

    private function money(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /**
     * @return array<int, string>
     */
    private function wrap(string $value, int $length): array
    {
        $lines = [];

        foreach (preg_split('/\r\n|\r|\n/', $value) ?: [] as $paragraph) {
            $lines = array_merge($lines, str_split(trim($paragraph), $length) ?: ['']);
        }

        return array_values(array_filter($lines, fn (string $line) => $line !== ''));
    }

    private function buildPdf(string $stream): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset)."\n";
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}

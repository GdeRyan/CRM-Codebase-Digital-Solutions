<?php

namespace App\Services;

use App\Models\Proposal;
use Illuminate\Support\Str;

/**
 * Pembuat PDF template proposal dari data proyek, fitur, dan penawaran.
 */
class ProposalPdfService
{
    private const NAVY = '0.078 0.129 0.239';

    private const AMBER = '0.988 0.639 0.067';

    private const GRAY = '0.45 0.45 0.48';

    private const BLACK = '0.08 0.08 0.09';

    public function generate(Proposal $proposal): string
    {
        $proposal->loadMissing([
            'project.company',
            'project.features.complexityRate',
            'uploadedBy',
        ]);

        $project = $proposal->project;
        $company = $project?->company;
        $features = $project?->features ?? collect();
        $featureTotal = (float) $features->sum('feature_cost');

        $pdf = new PdfBuilder;
        $pdf->withFooter(
            'Proposal '.$proposal->version_label.' · '.($project?->name ?? '-')
            .' · Dokumen dibuat otomatis oleh Codebase CRM.',
        );

        $this->drawCoverHeader($pdf, $proposal);

        $pdf->text(42, $pdf->y, 9, 'DITUJUKAN KEPADA', true, self::GRAY);
        $pdf->text(300, $pdf->y, 9, 'INFORMASI PROYEK', true, self::GRAY);
        $pdf->y -= 17;

        $pdf->text(42, $pdf->y, 13, $company?->name ?? '-', true, self::BLACK);
        $pdf->text(300, $pdf->y, 10, 'Layanan: '.($project?->service_type?->label() ?? '-'), false, self::BLACK);
        $pdf->y -= 15;

        if ($company?->address) {
            $pdf->text(42, $pdf->y, 9, Str::limit($company->address, 44), false, self::GRAY);
        }
        $pdf->text(
            300,
            $pdf->y,
            10,
            'Tenggat: '.($project?->deadline?->format('d-m-Y') ?? '-'),
            false,
            self::BLACK,
        );
        $pdf->y -= 14;

        $contact = collect([$company?->phone, $company?->email])->filter()->implode(' · ');
        if ($contact !== '') {
            $pdf->text(42, $pdf->y, 9, Str::limit($contact, 46), false, self::GRAY);
        }
        $pdf->text(
            300,
            $pdf->y,
            10,
            'Disiapkan oleh: '.($proposal->uploadedBy?->name ?? '-'),
            false,
            self::BLACK,
        );
        $pdf->y -= 28;

        $this->sectionTitle($pdf, $proposal, 'RINGKASAN KEBUTUHAN');
        $this->paragraph($pdf, $proposal, $project?->description, 'Deskripsi proyek belum diisi.');
        $this->paragraph($pdf, $proposal, $project?->problem_solved, 'Masalah yang diselesaikan belum diisi.');
        $this->paragraph($pdf, $proposal, $project?->required_features, 'Fitur yang dibutuhkan belum diisi.');
        $this->paragraph($pdf, $proposal, $project?->business_rules, 'Aturan bisnis belum diisi.');

        $this->sectionTitle($pdf, $proposal, 'RINCIAN FITUR & ESTIMASI BIAYA');

        if ($features->isEmpty()) {
            $pdf->ensureSpace(26, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $proposal));
            $pdf->text(42, $pdf->y, 10, 'Belum ada rincian fitur pada proyek ini.', false, self::GRAY);
            $pdf->y -= 20;
        } else {
            $this->drawFeatureTableHeader($pdf, $proposal);
            $pdf->y += 6;

            foreach ($features->values() as $index => $feature) {
                $pdf->ensureSpace(22, function (PdfBuilder $builder) use ($proposal): void {
                    $this->drawContinuationHeader($builder, $proposal);
                    $this->drawFeatureTableHeader($builder, $proposal);
                });

                $pdf->text(50, $pdf->y, 9, (string) ($index + 1), false, self::GRAY);
                $pdf->text(75, $pdf->y, 9, Str::limit($feature->name, 46, '...'), false, self::BLACK);
                $pdf->text(
                    340,
                    $pdf->y,
                    9,
                    $feature->complexityRate?->level_name
                        ? __('enums.complexity_level.'.$feature->complexityRate->level_name)
                        : '-',
                    false,
                    self::GRAY,
                );
                $pdf->text(430, $pdf->y, 9, $feature->priority->label(), false, self::GRAY);
                $pdf->textRight(553, $pdf->y, 9, $this->money((float) $feature->feature_cost), false, self::BLACK);
                $pdf->y -= 18;
            }
        }

        $pdf->ensureSpace(54, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $proposal));
        $pdf->line(340, $pdf->y + 8, 553, $pdf->y + 8);
        $pdf->text(340, $pdf->y - 4, 9, 'Total Estimasi Fitur', false, self::GRAY);
        $pdf->textRight(553, $pdf->y - 4, 10, $this->money($featureTotal), false, self::BLACK);
        $pdf->y -= 22;
        $pdf->text(340, $pdf->y, 10, 'Total Penawaran', true, self::NAVY);
        $pdf->textRight(
            553,
            $pdf->y - 1,
            14,
            $this->money((float) $proposal->snapshot_total_cost),
            true,
            self::NAVY,
        );
        $pdf->y -= 32;

        $this->sectionTitle($pdf, $proposal, 'CATATAN & KETENTUAN');

        if ($proposal->revision_notes) {
            $pdf->ensureSpace(18, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $proposal));
            $pdf->text(42, $pdf->y, 9, 'Catatan Proposal', true, self::NAVY);
            $pdf->y -= 15;
            $this->paragraph($pdf, $proposal, $proposal->revision_notes, '', 9.5);
        }

        $terms = [
            '1. Penawaran ini berlaku selama 14 hari sejak tanggal proposal.',
            '2. Harga dapat disesuaikan apabila terjadi perubahan ruang lingkup pekerjaan.',
            '3. Pembayaran mengikuti termin yang disepakati dalam kontrak/SPK.',
            '4. Pajak dan biaya pihak ketiga mengikuti ketentuan yang berlaku.',
        ];

        foreach ($terms as $term) {
            $this->paragraph($pdf, $proposal, $term, '', 9.5, 14);
        }

        $pdf->ensureSpace(58, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $proposal));
        $pdf->y -= 8;
        $pdf->text(340, $pdf->y, 9, 'Hormat kami,', false, self::GRAY);
        $pdf->y -= 26;
        $pdf->text(340, $pdf->y, 10, 'Codebase Digital Solutions', true, self::NAVY);
        $pdf->y -= 15;
        $pdf->text(340, $pdf->y, 9, $proposal->uploadedBy?->name ?? 'Tim Codebase', false, self::BLACK);

        return $pdf->generate();
    }

    private function drawCoverHeader(PdfBuilder $pdf, Proposal $proposal): void
    {
        $pdf->rect(0, 742, PdfBuilder::WIDTH, 100, self::NAVY);
        $pdf->rect(0, 738, PdfBuilder::WIDTH, 4, self::AMBER);
        $pdf->text(42, 796, 24, 'PROPOSAL PENAWARAN', true, '1 1 1');
        $pdf->text(42, 772, 11, 'Proyek: '.($proposal->project?->name ?? '-'), false, '0.9 0.9 0.9');
        $pdf->text(
            392,
            796,
            10,
            $proposal->version_label.' · '.$proposal->status->label(),
            true,
            '1 1 1',
        );
        $pdf->text(
            392,
            776,
            9,
            'Tanggal: '.($proposal->created_at?->format('d-m-Y') ?? '-'),
            false,
            '0.9 0.9 0.9',
        );
        $pdf->y = 706;
    }

    private function drawContinuationHeader(PdfBuilder $pdf, Proposal $proposal): void
    {
        $pdf->text(42, 812, 9, 'PROPOSAL PENAWARAN · '.$proposal->version_label, true, self::NAVY);
        $pdf->textRight(553, 812, 8, $proposal->project?->name ?? '-', false, self::GRAY);
        $pdf->line(42, 802, 553, 802);
        $pdf->y = 780;
    }

    private function sectionTitle(PdfBuilder $pdf, Proposal $proposal, string $title): void
    {
        $pdf->ensureSpace(30, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $proposal));
        $pdf->text(42, $pdf->y, 10, $title, true, self::NAVY);
        $pdf->line(42, $pdf->y - 6, 553, $pdf->y - 6);
        $pdf->y -= 20;
    }

    private function drawFeatureTableHeader(PdfBuilder $pdf, Proposal $proposal): void
    {
        $pdf->ensureSpace(28, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $proposal));
        $pdf->rect(42, $pdf->y - 5, 511, 22, '0.92 0.92 0.93');
        $pdf->text(50, $pdf->y + 1, 8, 'NO', true, self::NAVY);
        $pdf->text(75, $pdf->y + 1, 8, 'FITUR', true, self::NAVY);
        $pdf->text(340, $pdf->y + 1, 8, 'KOMPLEKSITAS', true, self::NAVY);
        $pdf->text(430, $pdf->y + 1, 8, 'PRIORITAS', true, self::NAVY);
        $pdf->textRight(553, $pdf->y + 1, 8, 'BIAYA', true, self::NAVY);
        $pdf->y -= 22;
    }

    private function paragraph(
        PdfBuilder $pdf,
        Proposal $proposal,
        ?string $text,
        string $fallback,
        float $size = 9.5,
        float $lineHeight = 13.5,
    ): void {
        $lines = $pdf->wrap(Str::limit($text ?: $fallback, 1200), 104);

        foreach ($lines as $line) {
            $pdf->ensureSpace($lineHeight + 2, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $proposal));
            $pdf->text(42, $pdf->y, $size, $line ?: ' ', false, self::BLACK);
            $pdf->y -= $lineHeight;
        }

        $pdf->y -= 5;
    }

    private function money(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}

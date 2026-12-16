<?php

namespace App\Services;

use App\Models\Contract;
use Illuminate\Support\Str;

/**
 * Pembuat PDF template kontrak/SPK dan NDA dari data kontrak proyek.
 */
class ContractPdfService
{
    private const NAVY = '0.078 0.129 0.239';

    private const AMBER = '0.988 0.639 0.067';

    private const GRAY = '0.45 0.45 0.48';

    private const BLACK = '0.08 0.08 0.09';

    public function generate(Contract $contract, string $template = 'spk'): string
    {
        $contract->loadMissing([
            'company.primaryPic',
            'project.features.complexityRate',
            'milestones',
        ]);

        return $template === 'nda'
            ? $this->generateNda($contract)
            : $this->generateSpk($contract);
    }

    private function generateSpk(Contract $contract): string
    {
        $company = $contract->company;
        $project = $contract->project;
        $pdf = $this->makeBuilder(
            'Kontrak '.$contract->contract_number.' · '.($company?->name ?? '-'),
        );

        $this->drawCoverHeader($pdf, $contract, 'SURAT PERJANJIAN KERJA', 'Kontrak '.$contract->contract_number);
        $this->drawParties($pdf, $contract);

        $this->sectionTitle($pdf, $contract, 'INFORMASI PROYEK');
        $this->paragraph($pdf, $contract, 'Nama Proyek: '.($project?->name ?? '-'), 10, self::BLACK);
        $this->paragraph(
            $pdf,
            $contract,
            'Tipe Layanan: '.($project?->service_type?->label() ?? '-')
            .' · Tenggat: '.($project?->deadline?->format('d-m-Y') ?? '-')
            .' · Nilai Kontrak: '.$this->money((float) $contract->base_contract_value),
            10,
            self::BLACK,
        );

        $this->sectionTitle($pdf, $contract, 'LINGKUP PEKERJAAN');
        $this->paragraph($pdf, $contract, $project?->description, 9.5);
        if ($project?->required_features) {
            $this->paragraph($pdf, $contract, 'Fitur utama: '.$project->required_features, 9.5);
        }
        if ($project?->business_rules) {
            $this->paragraph($pdf, $contract, 'Aturan bisnis: '.$project->business_rules, 9.5);
        }

        $this->sectionTitle($pdf, $contract, 'NILAI KONTRAK & TERMIN');
        $pdf->ensureSpace(32, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $contract));
        $pdf->text(42, $pdf->y, 10, 'Nilai Dasar Kontrak', true, self::GRAY);
        $pdf->textRight(553, $pdf->y, 15, $this->money((float) $contract->base_contract_value), true, self::NAVY);
        $pdf->y -= 24;

        $milestones = $contract->milestones->sortBy('sequence_no')->values();

        if ($milestones->isEmpty()) {
            $this->paragraph($pdf, $contract, 'Belum ada rincian milestone pada kontrak ini.', 9.5);
        } else {
            $this->drawMilestoneHeader($pdf, $contract);

            foreach ($milestones as $milestone) {
                $pdf->ensureSpace(22, function (PdfBuilder $builder) use ($contract): void {
                    $this->drawContinuationHeader($builder, $contract);
                    $this->drawMilestoneHeader($builder, $contract);
                });

                $pdf->text(50, $pdf->y, 9, (string) $milestone->sequence_no, false, self::GRAY);
                $pdf->text(75, $pdf->y, 9, Str::limit($milestone->title, 42, '...'), false, self::BLACK);
                $pdf->text(310, $pdf->y, 9, $milestone->due_date?->format('d-m-Y') ?? '-', false, self::GRAY);
                $pdf->textRight(468, $pdf->y, 9, $this->money((float) $milestone->termin_amount), false, self::BLACK);
                $pdf->text(482, $pdf->y, 8, $milestone->payment_status->label(), false, self::GRAY);
                $pdf->y -= 18;
            }
        }

        $this->sectionTitle($pdf, $contract, 'KETENTUAN POKOK');
        foreach ([
            '1. Pihak Pertama melaksanakan pekerjaan sesuai ruang lingkup dan tenggat yang disepakati.',
            '2. Pembayaran dilakukan sesuai jadwal termin pada milestone dan diverifikasi melalui bukti pembayaran.',
            '3. Perubahan lingkup pekerjaan wajib disepakati secara tertulis oleh kedua pihak.',
            '4. Pekerjaan dinyatakan selesai setelah seluruh milestone dan kewajiban pembayaran terpenuhi.',
        ] as $clause) {
            $this->paragraph($pdf, $contract, $clause, 9.5, self::BLACK, 14);
        }

        $this->drawSignature($pdf, $contract);

        return $pdf->generate();
    }

    private function generateNda(Contract $contract): string
    {
        $company = $contract->company;
        $project = $contract->project;
        $pdf = $this->makeBuilder(
            'NDA '.$contract->contract_number.' · '.($company?->name ?? '-'),
        );

        $this->drawCoverHeader(
            $pdf,
            $contract,
            'PERJANJIAN KERAHASIAAN',
            'NDA · '.$contract->contract_number,
        );
        $this->drawParties($pdf, $contract);

        $this->sectionTitle($pdf, $contract, 'LATAR BELAKANG');
        $this->paragraph(
            $pdf,
            $contract,
            'Para pihak sepakat untuk membahas dan/atau melaksanakan kerja sama pada proyek '
            .($project?->name ?? '-').' ('.$contract->contract_number.'). Dalam rangka kerja sama tersebut, '
            .'para pihak dapat saling memberikan informasi yang bersifat rahasia.',
            9.5,
        );

        $clauses = [
            'PASAL 1 - DEFINISI' => 'Informasi Rahasia mencakup seluruh data, dokumen, desain, kode, proses bisnis, '
                .'harga, daftar klien, dan informasi lain yang diberikan oleh salah satu pihak dan ditandai atau '
                .'secara wajar dianggap rahasia.',
            'PASAL 2 - KEWAJIBAN PARA PIHAK' => 'Para pihak wajib menjaga kerahasiaan informasi, membatasi akses '
                .'hanya kepada personel yang membutuhkan, dan tidak mengungkapkan informasi kepada pihak ketiga '
                .'tanpa persetujuan tertulis pihak pemberi informasi.',
            'PASAL 3 - PENGECUALIAN' => 'Kewajiban kerahasiaan tidak berlaku untuk informasi yang telah menjadi '
                .'milik publik bukan karena pelanggaran perjanjian ini, atau wajib diungkapkan berdasarkan peraturan '
                .'perundang-undangan yang berlaku.',
            'PASAL 4 - JANGKA WAKTU' => 'Perjanjian kerahasiaan ini berlaku sejak tanggal penandatanganan dan '
                .'tetap berlaku selama 2 (dua) tahun setelah kerja sama berakhir.',
            'PASAL 5 - PENGEMBALIAN DATA' => 'Atas permintaan pihak pemberi informasi, pihak penerima wajib '
                .'mengembalikan atau memusnahkan seluruh informasi rahasia beserta salinannya.',
            'PASAL 6 - HUKUM YANG BERLAKU' => 'Perjanjian ini tunduk pada hukum yang berlaku di Republik Indonesia. '
                .'Setiap perselisihan akan diselesaikan terlebih dahulu secara musyawarah.',
        ];

        foreach ($clauses as $title => $body) {
            $this->sectionTitle($pdf, $contract, $title);
            $this->paragraph($pdf, $contract, $body, 9.5);
        }

        $this->drawSignature($pdf, $contract);

        return $pdf->generate();
    }

    private function makeBuilder(string $footer): PdfBuilder
    {
        $pdf = new PdfBuilder;
        $pdf->withFooter($footer.' · Dokumen dibuat otomatis oleh Codebase CRM.');

        return $pdf;
    }

    private function drawCoverHeader(
        PdfBuilder $pdf,
        Contract $contract,
        string $title,
        string $subtitle,
    ): void {
        $pdf->rect(0, 742, PdfBuilder::WIDTH, 100, self::NAVY);
        $pdf->rect(0, 738, PdfBuilder::WIDTH, 4, self::AMBER);
        $pdf->text(42, 796, 22, $title, true, '1 1 1');
        $pdf->text(42, 772, 11, $subtitle, false, '0.9 0.9 0.9');
        $pdf->text(395, 796, 10, $contract->status->label(), true, '1 1 1');
        $pdf->text(
            395,
            776,
            9,
            'Tanggal: '.($contract->signed_at?->format('d-m-Y') ?? now()->format('d-m-Y')),
            false,
            '0.9 0.9 0.9',
        );
        $pdf->y = 706;
    }

    private function drawContinuationHeader(PdfBuilder $pdf, Contract $contract): void
    {
        $pdf->text(42, 812, 9, 'DOKUMEN KONTRAK · '.$contract->contract_number, true, self::NAVY);
        $pdf->textRight(553, 812, 8, $contract->company?->name ?? '-', false, self::GRAY);
        $pdf->line(42, 802, 553, 802);
        $pdf->y = 780;
    }

    private function drawParties(PdfBuilder $pdf, Contract $contract): void
    {
        $company = $contract->company;
        $pic = $company?->primaryPic;
        $contact = collect([$company?->phone, $company?->email])->filter()->implode(' · ');

        $pdf->text(42, $pdf->y, 9, 'PIHAK PERTAMA', true, self::GRAY);
        $pdf->text(300, $pdf->y, 9, 'PIHAK KEDUA', true, self::GRAY);
        $pdf->y -= 17;

        $pdf->text(42, $pdf->y, 12, 'Codebase Digital Solutions', true, self::NAVY);
        $pdf->text(300, $pdf->y, 12, $company?->name ?? '-', true, self::BLACK);
        $pdf->y -= 15;

        $pdf->text(42, $pdf->y, 9, 'Penyedia jasa pengembangan digital.', false, self::GRAY);
        $pdf->text(300, $pdf->y, 9, Str::limit($company?->address ?? '-', 46), false, self::GRAY);
        $pdf->y -= 14;

        if ($contact !== '') {
            $pdf->text(300, $pdf->y, 9, Str::limit($contact, 46), false, self::GRAY);
            $pdf->y -= 14;
        }

        if ($pic !== null) {
            $pdf->text(
                300,
                $pdf->y,
                9,
                'PIC: '.$pic->name.($pic->position ? ' · '.$pic->position : ''),
                false,
                self::GRAY,
            );
            $pdf->y -= 14;
        }

        $pdf->y -= 12;
    }

    private function sectionTitle(PdfBuilder $pdf, Contract $contract, string $title): void
    {
        $pdf->ensureSpace(30, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $contract));
        $pdf->text(42, $pdf->y, 10, $title, true, self::NAVY);
        $pdf->line(42, $pdf->y - 6, 553, $pdf->y - 6);
        $pdf->y -= 20;
    }

    private function drawMilestoneHeader(PdfBuilder $pdf, Contract $contract): void
    {
        $pdf->ensureSpace(28, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $contract));
        $pdf->rect(42, $pdf->y - 5, 511, 22, '0.92 0.92 0.93');
        $pdf->text(50, $pdf->y + 1, 8, 'NO', true, self::NAVY);
        $pdf->text(75, $pdf->y + 1, 8, 'MILESTONE', true, self::NAVY);
        $pdf->text(310, $pdf->y + 1, 8, 'TENGGAT', true, self::NAVY);
        $pdf->textRight(468, $pdf->y + 1, 8, 'NOMINAL', true, self::NAVY);
        $pdf->text(482, $pdf->y + 1, 8, 'STATUS', true, self::NAVY);
        $pdf->y -= 22;
    }

    private function drawSignature(PdfBuilder $pdf, Contract $contract): void
    {
        $pdf->ensureSpace(104, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $contract));
        $pdf->y -= 8;

        $pdf->text(42, $pdf->y, 9, 'PIHAK PERTAMA', true, self::GRAY);
        $pdf->text(320, $pdf->y, 9, 'PIHAK KEDUA', true, self::GRAY);
        $pdf->y -= 26;

        $pdf->line(42, $pdf->y, 220, $pdf->y);
        $pdf->line(320, $pdf->y, 498, $pdf->y);
        $pdf->y -= 14;

        $pdf->text(42, $pdf->y, 10, 'Codebase Digital Solutions', true, self::NAVY);
        $pdf->text(320, $pdf->y, 10, $contract->company?->name ?? '-', true, self::BLACK);
        $pdf->y -= 14;

        $signer = $contract->approved_by_name ?: '________________';
        $pdf->text(320, $pdf->y, 9, $signer, false, self::BLACK);
        $pdf->y -= 14;

        if ($contract->signed_at !== null) {
            $pdf->text(320, $pdf->y, 9, 'Ditandatangani: '.$contract->signed_at->format('d-m-Y'), false, self::GRAY);
        }
    }

    private function paragraph(
        PdfBuilder $pdf,
        Contract $contract,
        ?string $text,
        float $size = 9.5,
        string $color = self::BLACK,
        float $lineHeight = 13.5,
    ): void {
        $lines = $pdf->wrap(Str::limit((string) $text, 1200), 104);

        foreach ($lines as $line) {
            $pdf->ensureSpace($lineHeight + 2, fn (PdfBuilder $builder) => $this->drawContinuationHeader($builder, $contract));
            $pdf->text(42, $pdf->y, $size, $line ?: ' ', false, $color);
            $pdf->y -= $lineHeight;
        }

        $pdf->y -= 5;
    }

    private function money(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}

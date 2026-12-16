<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Proposal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Service ini membuat file Excel data CRM sesuai filter.
 */
class ClientExportService
{
    /**
     * @return array<string, int>
     */
    public function summary(array $filters): array
    {
        $summary = [
            'companies' => $this->companyQuery($filters)->count(),
            'projects' => $this->projectQuery($filters)->count(),
            'proposals' => $this->proposalQuery($filters)->count(),
            'contracts' => $this->contractQuery($filters)->count(),
            'invoices' => $this->invoiceQuery($filters)->count(),
            'payments' => $this->paymentQuery($filters)->count(),
        ];

        $summary['total'] = array_sum($summary);

        return $summary;
    }

    public function filename(): string
    {
        return 'crm-export-'.now()->format('Y-m-d').'.xlsx';
    }

    public function build(array $filters): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;

        $companySheet = $spreadsheet->getActiveSheet();
        $companySheet->setTitle(__('exports.sheets.companies'));
        $this->writeCompanySheet($companySheet, $filters);

        $sheets = [
            'projects' => fn (Worksheet $sheet) => $this->writeProjectSheet($sheet, $filters),
            'proposals' => fn (Worksheet $sheet) => $this->writeProposalSheet($sheet, $filters),
            'contracts' => fn (Worksheet $sheet) => $this->writeContractSheet($sheet, $filters),
            'invoices' => fn (Worksheet $sheet) => $this->writeInvoiceSheet($sheet, $filters),
            'payments' => fn (Worksheet $sheet) => $this->writePaymentSheet($sheet, $filters),
        ];

        foreach ($sheets as $key => $writer) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle(__('exports.sheets.'.$key));
            $writer($sheet);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function writeCompanySheet(Worksheet $sheet, array $filters): void
    {
        $headers = array_values(__('exports.company_headers'));
        $this->writeHeader($sheet, $headers);

        $companies = $this->companyQuery($filters)
            ->with(['primaryPic', 'source'])
            ->withCount('projects')
            ->orderBy('name')
            ->get();

        $row = 2;

        foreach ($companies as $company) {
            $pic = $company->primaryPic;

            $sheet->fromArray([
                $row - 1,
                $company->name,
                $company->sector,
                $company->address,
                $company->website,
                $company->phone,
                $company->email,
                $company->source?->name,
                $company->status->label(),
                $pic?->name,
                $pic?->position,
                $pic?->phone,
                $pic?->email,
                $company->projects_count,
                $company->created_at?->format('d-m-Y'),
            ], null, 'A'.$row);

            $row++;
        }

        $this->styleSheet($sheet, 'O', max(1, $row - 1), 'D');
    }

    private function writeProjectSheet(Worksheet $sheet, array $filters): void
    {
        $headers = array_values(__('exports.project_headers'));
        $this->writeHeader($sheet, $headers);

        $projects = $this->projectQuery($filters)
            ->with('company:id,name')
            ->orderByDesc('created_at')
            ->get();

        $row = 2;

        foreach ($projects as $project) {
            $sheet->fromArray([
                $row - 1,
                $project->name,
                $project->company?->name,
                $project->service_type->label(),
                $project->deadline?->format('d-m-Y'),
                $project->final_outcome?->label(),
                $project->description,
                $project->problem_solved,
                $project->required_features,
                $project->business_rules,
                $project->created_at?->format('d-m-Y'),
            ], null, 'A'.$row);

            $row++;
        }

        $this->styleSheet($sheet, 'K', max(1, $row - 1), 'H');
    }

    private function writeProposalSheet(Worksheet $sheet, array $filters): void
    {
        $headers = array_values(__('exports.proposal_headers'));
        $this->writeHeader($sheet, $headers);

        $proposals = $this->proposalQuery($filters)
            ->with(['project.company:id,name', 'uploadedBy:id,name'])
            ->orderByDesc('created_at')
            ->get();

        $row = 2;

        foreach ($proposals as $proposal) {
            $sheet->fromArray([
                $row - 1,
                $proposal->version_label,
                $proposal->project?->name,
                $proposal->project?->company?->name,
                $proposal->status->label(),
                (float) $proposal->snapshot_total_cost,
                $proposal->revision_notes,
                $proposal->uploadedBy?->name,
                $proposal->created_at?->format('d-m-Y'),
            ], null, 'A'.$row);

            $row++;
        }

        $this->styleSheet($sheet, 'I', max(1, $row - 1), 'G');
    }

    private function writeContractSheet(Worksheet $sheet, array $filters): void
    {
        $headers = array_values(__('exports.contract_headers'));
        $this->writeHeader($sheet, $headers);

        $contracts = $this->contractQuery($filters)
            ->with(['project:id,name', 'company:id,name'])
            ->orderByDesc('created_at')
            ->get();

        $row = 2;

        foreach ($contracts as $contract) {
            $sheet->fromArray([
                $row - 1,
                $contract->contract_number,
                $contract->project?->name,
                $contract->company?->name,
                (float) $contract->base_contract_value,
                $contract->status->label(),
                $contract->approved_by_name,
                $contract->is_approved_signed ? __('exports.yes') : __('exports.no'),
                $contract->signed_at?->format('d-m-Y H:i'),
                $contract->created_at?->format('d-m-Y'),
            ], null, 'A'.$row);

            $row++;
        }

        $this->styleSheet($sheet, 'J', max(1, $row - 1), 'C');
    }

    private function writeInvoiceSheet(Worksheet $sheet, array $filters): void
    {
        $headers = array_values(__('exports.invoice_headers'));
        $this->writeHeader($sheet, $headers);

        $invoices = $this->invoiceQuery($filters)
            ->with(['contract.project:id,name', 'contract.company:id,name', 'milestone:id,title'])
            ->orderByDesc('created_at')
            ->get();

        $row = 2;

        foreach ($invoices as $invoice) {
            $sheet->fromArray([
                $row - 1,
                $invoice->invoice_number,
                $invoice->contract?->contract_number,
                $invoice->contract?->project?->name,
                $invoice->contract?->company?->name,
                $invoice->milestone?->title,
                $invoice->issue_date?->format('d-m-Y'),
                $invoice->due_date?->format('d-m-Y'),
                (float) $invoice->amount,
                $invoice->effectiveStatus()->label(),
                $invoice->notes,
                $invoice->created_at?->format('d-m-Y'),
            ], null, 'A'.$row);

            $row++;
        }

        $this->styleSheet($sheet, 'L', max(1, $row - 1), 'K');
    }

    private function writePaymentSheet(Worksheet $sheet, array $filters): void
    {
        $headers = array_values(__('exports.payment_headers'));
        $this->writeHeader($sheet, $headers);

        $payments = $this->paymentQuery($filters)
            ->with(['contract.project:id,name', 'contract.company:id,name', 'milestone:id,title'])
            ->orderByDesc('created_at')
            ->get();

        $row = 2;

        foreach ($payments as $payment) {
            $sheet->fromArray([
                $row - 1,
                $payment->contract?->contract_number,
                $payment->contract?->project?->name,
                $payment->contract?->company?->name,
                $payment->milestone?->title,
                $payment->payment_type->label(),
                (float) $payment->amount,
                $payment->verification_status->label(),
                $payment->paid_at?->format('d-m-Y H:i'),
                $payment->created_at?->format('d-m-Y'),
            ], null, 'A'.$row);

            $row++;
        }

        $this->styleSheet($sheet, 'J', max(1, $row - 1), 'C');
    }

    private function companyQuery(array $filters): Builder
    {
        $query = Company::query();

        $this->applyPeriod($query, 'created_at', $filters);
        $this->applyCompanyAttributes($query, $filters);

        return $query;
    }

    private function projectQuery(array $filters): Builder
    {
        $query = Project::query();

        $this->applyPeriod($query, 'created_at', $filters);
        $this->applyRelatedCompanyFilters($query, 'company', $filters);

        return $query;
    }

    private function proposalQuery(array $filters): Builder
    {
        $query = Proposal::query();

        $this->applyPeriod($query, 'created_at', $filters);
        $this->applyRelatedCompanyFilters($query, 'project.company', $filters);

        return $query;
    }

    private function contractQuery(array $filters): Builder
    {
        $query = Contract::query();

        $this->applyPeriod($query, 'created_at', $filters);
        $this->applyRelatedCompanyFilters($query, 'company', $filters);

        return $query;
    }

    private function invoiceQuery(array $filters): Builder
    {
        $query = Invoice::query();

        $this->applyPeriod($query, 'created_at', $filters);
        $this->applyRelatedCompanyFilters($query, 'contract.company', $filters);

        return $query;
    }

    private function paymentQuery(array $filters): Builder
    {
        $query = Payment::query();

        $this->applyPeriod($query, 'created_at', $filters);
        $this->applyRelatedCompanyFilters($query, 'contract.company', $filters);

        return $query;
    }

    private function applyCompanyAttributes(Builder $query, array $filters): void
    {
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['source_id'])) {
            $query->where('source_id', $filters['source_id']);
        }
    }

    private function applyRelatedCompanyFilters(Builder $query, string $relation, array $filters): void
    {
        if (empty($filters['status']) && empty($filters['source_id'])) {
            return;
        }

        $query->whereHas($relation, function (Builder $query) use ($filters): void {
            $this->applyCompanyAttributes($query, $filters);
        });
    }

    private function applyPeriod(Builder $query, string $column, array $filters): void
    {
        $from = filled($filters['period_from'] ?? null)
            ? Carbon::parse($filters['period_from'])->startOfDay()
            : null;
        $to = filled($filters['period_to'] ?? null)
            ? Carbon::parse($filters['period_to'])->endOfDay()
            : null;

        if ($from !== null) {
            $query->where($column, '>=', $from);
        }

        if ($to !== null) {
            $query->where($column, '<=', $to);
        }
    }

    /**
     * @param  array<int, string>  $headers
     */
    private function writeHeader(Worksheet $sheet, array $headers): void
    {
        $sheet->fromArray($headers, null, 'A1');

        $lastColumn = $sheet->getHighestColumn();
        $range = 'A1:'.$lastColumn.'1';

        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($range)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FF1C1C1C');
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->freezePane('A2');
        $sheet->getRowDimension(1)->setRowHeight(22);
    }

    private function styleSheet(
        Worksheet $sheet,
        string $lastColumn,
        int $lastRow,
        string $wideColumn,
    ): void {
        $headerRange = 'A1:'.$lastColumn.'1';

        $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        if ($lastRow >= 2) {
            $sheet->getStyle('A2:'.$lastColumn.$lastRow)
                ->getAlignment()
                ->setWrapText(true);
        }

        $sheet->setAutoFilter('A1:'.$lastColumn.max(1, $lastRow));

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->getColumnDimension($wideColumn)->setWidth(45);
    }
}

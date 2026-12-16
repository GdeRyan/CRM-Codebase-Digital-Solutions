<?php

namespace App\Http\Controllers;

use App\Enums\CompanyStatus;
use App\Http\Requests\Export\ExportRequest;
use App\Models\Company;
use App\Models\Source;
use App\Services\ClientExportService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Controller ini menangani halaman dan unduhan export Excel.
 */
class ExportController extends Controller
{
    public function __construct(
        private readonly ClientExportService $exports,
    ) {}

    public function index(ExportRequest $request): Response
    {
        $this->authorize('viewAny', Company::class);

        $filters = $request->validated();

        return Inertia::render('Exports/Index', [
            'summary' => $this->exports->summary($filters),
            'filters' => $filters,
            'statuses' => CompanyStatus::options(),
            'sources' => Source::active()->get(['id', 'name']),
            'exportUrl' => route('exports.clients'),
            'filename' => $this->exports->filename(),
            'zipAvailable' => extension_loaded('zip'),
        ]);
    }

    public function clients(ExportRequest $request): BinaryFileResponse|RedirectResponse
    {
        $this->authorize('viewAny', Company::class);

        if (! extension_loaded('zip')) {
            return redirect()
                ->route('exports.index')
                ->with('error', __('messages.export_zip_missing'));
        }

        try {
            $spreadsheet = $this->exports->build($request->validated());

            $path = tempnam(storage_path('app/private'), 'crm-export-');

            if ($path === false) {
                throw new \RuntimeException('Temporary export file could not be created.');
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save($path);
            $spreadsheet->disconnectWorksheets();

            return response()
                ->download($path, $this->exports->filename(), [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ])
                ->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('exports.index')
                ->with('error', __('messages.export_failed'));
        }
    }
}

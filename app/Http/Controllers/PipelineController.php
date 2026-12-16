<?php

namespace App\Http\Controllers;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\Source;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller ini menangani papan pipeline status klien.
 */
class PipelineController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('viewAny', Company::class);

        $filters = [
            'q' => $request->string('q')->toString(),
            'source_id' => $request->string('source_id')->toString(),
        ];

        $companies = Company::query()
            ->with(['primaryPic:id,company_id,name,phone,is_primary', 'source:id,name'])
            ->withCount('projects')
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('sector', 'like', $term)
                        ->orWhereHas('pics', fn (Builder $query) => $query->where('name', 'like', $term));
                });
            })
            ->when($filters['source_id'] !== '', function (Builder $query) use ($filters): void {
                $query->where('source_id', $filters['source_id']);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Company $company) => [
                'id' => $company->id,
                'name' => $company->name,
                'sector' => $company->sector,
                'source' => $company->source?->name,
                'status' => $company->status->value,
                'status_label' => $company->status->label(),
                'primary_pic' => $company->primaryPic ? [
                    'name' => $company->primaryPic->name,
                    'phone' => $company->primaryPic->phone,
                ] : null,
                'projects_count' => $company->projects_count,
                'show_url' => route('clients.show', $company),
                'status_update_url' => route('clients.status.update', $company),
                'created_at' => $company->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return Inertia::render('Pipeline/Index', [
            'companies' => $companies,
            'filters' => $filters,
            'statuses' => CompanyStatus::options(),
            'sources' => Source::active()->get(['id', 'name']),
        ]);
    }
}

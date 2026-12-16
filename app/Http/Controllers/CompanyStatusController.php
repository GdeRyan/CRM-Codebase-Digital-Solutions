<?php

namespace App\Http\Controllers;

use App\Enums\CompanyStatus;
use App\Http\Requests\Company\UpdateCompanyStatusRequest;
use App\Models\Company;
use App\Services\CompanyStatusTransitionService;
use Illuminate\Http\RedirectResponse;

/**
 * Controller ini menangani perubahan status pipeline klien secara manual.
 */
class CompanyStatusController extends Controller
{
    public function __construct(
        private readonly CompanyStatusTransitionService $transitions,
    ) {}

    public function update(UpdateCompanyStatusRequest $request, Company $company): RedirectResponse
    {
        $this->authorize('update', $company);

        $this->transitions->transition(
            $company,
            CompanyStatus::from($request->validated('status')),
            $request->validated('reason'),
            $request->user(),
        );

        return back()->with('success', __('messages.company_status_updated'));
    }
}

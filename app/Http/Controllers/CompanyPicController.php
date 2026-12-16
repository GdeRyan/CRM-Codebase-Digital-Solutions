<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyPic\StoreCompanyPicRequest;
use App\Http\Requests\CompanyPic\UpdateCompanyPicRequest;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Services\CompanyPicService;
use Illuminate\Http\RedirectResponse;

/**
 * Controller ini menangani PIC perusahaan.
 */
class CompanyPicController extends Controller
{
    public function __construct(
        private readonly CompanyPicService $pics,
    ) {}

    public function store(StoreCompanyPicRequest $request, Company $company): RedirectResponse
    {
        $this->authorize('update', $company);

        $this->pics->create($company, $request->validated());

        return back()->with('success', __('messages.pic_created'));
    }

    public function update(UpdateCompanyPicRequest $request, CompanyPic $pic): RedirectResponse
    {
        $this->authorize('update', $pic->company);

        $this->pics->update($pic, $request->validated());

        return back()->with('success', __('messages.pic_updated'));
    }

    public function primary(CompanyPic $pic): RedirectResponse
    {
        $this->authorize('update', $pic->company);

        $this->pics->markPrimary($pic);

        return back()->with('success', __('messages.pic_primary_updated'));
    }

    public function destroy(CompanyPic $pic): RedirectResponse
    {
        $this->authorize('update', $pic->company);

        $this->pics->delete($pic);

        return back()->with('success', __('messages.pic_deleted'));
    }
}

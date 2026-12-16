<?php

namespace App\Http\Controllers;

use App\Http\Requests\ComplexityRate\ComplexityRateRequest;
use App\Models\ComplexityRate;
use App\Services\ComplexityRateService;
use Illuminate\Http\RedirectResponse;

/**
 * Controller master kompleksitas fitur.
 */
class ComplexityRateController extends Controller
{
    public function __construct(
        private readonly ComplexityRateService $rates,
    ) {}

    public function update(ComplexityRateRequest $request, ComplexityRate $complexityRate): RedirectResponse
    {
        $this->authorize('update', $complexityRate);

        $this->rates->update($complexityRate, $request->validated());

        return redirect()
            ->route('settings.index', ['tab' => 'complexity-rates'])
            ->with('success', __('messages.complexity_rate_updated'));
    }
}

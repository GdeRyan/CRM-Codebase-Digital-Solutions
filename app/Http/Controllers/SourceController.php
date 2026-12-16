<?php

namespace App\Http\Controllers;

use App\Http\Requests\Source\StoreSourceRequest;
use App\Http\Requests\Source\UpdateSourceRequest;
use App\Models\Source;
use App\Services\SourceService;
use Illuminate\Http\RedirectResponse;

/**
 * Controller ini menangani master data sumber klien.
 */
class SourceController extends Controller
{
    /**
     * Service sumber.
     */
    public function __construct(
        private readonly SourceService $sources,
    ) {}

    /**
     * Simpan sumber baru.
     */
    public function store(StoreSourceRequest $request): RedirectResponse
    {
        $this->authorize('create', Source::class);

        $this->sources->create($request->validated());

        return redirect()
            ->route('settings.index', ['tab' => 'sources'])
            ->with('success', __('messages.source_created'));
    }

    /**
     * Perbarui sumber.
     */
    public function update(UpdateSourceRequest $request, Source $source): RedirectResponse
    {
        $this->authorize('update', $source);

        $this->sources->update($source, $request->validated());

        return redirect()
            ->route('settings.index', ['tab' => 'sources'])
            ->with('success', __('messages.source_updated'));
    }

    /**
     * Hapus sumber yang belum dipakai.
     */
    public function destroy(Source $source): RedirectResponse
    {
        $this->authorize('delete', $source);

        $this->sources->delete($source);

        return redirect()
            ->route('settings.index', ['tab' => 'sources'])
            ->with('success', __('messages.source_deleted'));
    }
}

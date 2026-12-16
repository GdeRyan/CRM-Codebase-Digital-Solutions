<?php

namespace App\Http\Controllers;

use App\Http\Requests\Milestone\MilestoneRequest;
use App\Models\Contract;
use App\Models\Milestone;
use App\Services\MilestoneService;
use Illuminate\Http\RedirectResponse;

/**
 * Controller ini menangani milestone proyek.
 */
class MilestoneController extends Controller
{
    public function __construct(
        private readonly MilestoneService $milestones,
    ) {}

    public function store(MilestoneRequest $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        $this->milestones->create($contract, $request->validated());

        return back()->with('success', __('messages.milestone_created'));
    }

    public function update(MilestoneRequest $request, Milestone $milestone): RedirectResponse
    {
        $this->authorize('update', $milestone);

        $this->milestones->update($milestone, $request->validated());

        return back()->with('success', __('messages.milestone_updated'));
    }

    public function destroy(Milestone $milestone): RedirectResponse
    {
        $this->authorize('delete', $milestone);

        $this->milestones->delete($milestone);

        return back()->with('success', __('messages.milestone_deleted'));
    }
}

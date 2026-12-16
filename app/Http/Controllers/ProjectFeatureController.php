<?php

namespace App\Http\Controllers;

use App\Http\Requests\Feature\ProjectFeatureRequest;
use App\Models\Project;
use App\Models\ProjectFeature;
use App\Services\ProjectFeatureService;
use Illuminate\Http\RedirectResponse;

/**
 * Controller fitur proyek dan aturan fitur.
 */
class ProjectFeatureController extends Controller
{
    public function __construct(
        private readonly ProjectFeatureService $features,
    ) {}

    public function store(ProjectFeatureRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $this->features->create($project, $request->validated(), $request->user());

        return back()->with('success', __('messages.project_feature_created'));
    }

    public function update(ProjectFeatureRequest $request, ProjectFeature $feature): RedirectResponse
    {
        $this->authorize('update', $feature);

        $this->features->update($feature, $request->validated(), $request->user());

        return back()->with('success', __('messages.project_feature_updated'));
    }

    public function destroy(ProjectFeature $feature): RedirectResponse
    {
        $this->authorize('delete', $feature);

        $this->features->delete($feature);

        return back()->with('success', __('messages.project_feature_deleted'));
    }
}

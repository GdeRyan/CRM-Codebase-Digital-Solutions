<?php

namespace App\Http\Controllers;

use App\Enums\WhatsAppTemplateCategory;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdatePreferencesRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Models\ComplexityRate;
use App\Models\Source;
use App\Models\WhatsAppTemplate;
use App\Services\ComplexityRateService;
use App\Services\WhatsAppTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller ini menangani halaman pengaturan.
 */
class SettingsController extends Controller
{
    public function __construct(
        private readonly ComplexityRateService $complexityRates,
        private readonly WhatsAppTemplateService $whatsAppTemplates,
    ) {}

    /**
     * Tampilkan pengaturan pengguna dan master data.
     */
    public function index(Request $request): Response
    {
        $tab = $request->string('tab')->toString();

        if (! in_array($tab, ['profile', 'password', 'sources', 'preferences', 'complexity-rates', 'whatsapp-templates'], true)) {
            $tab = 'profile';
        }

        $user = $request->user();

        return Inertia::render('Settings/Index', [
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'locale' => $user->locale,
                'theme' => $user->theme,
            ],
            'sources' => Source::query()
                ->withCount([
                    'companies' => fn ($query) => $query->withTrashed(),
                ])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (Source $source) => [
                    'id' => $source->id,
                    'name' => $source->name,
                    'icon' => $source->icon,
                    'color' => $source->color,
                    'is_active' => $source->is_active,
                    'sort_order' => $source->sort_order,
                    'companies_count' => $source->companies_count,
                    'update_url' => route('sources.update', $source),
                    'delete_url' => route('sources.destroy', $source),
                ])
                ->values(),
            'complexityRates' => ComplexityRate::query()
                ->orderBy('id')
                ->get()
                ->map(fn (ComplexityRate $rate) => $this->complexityRates->payload($rate))
                ->values(),
            'whatsAppTemplates' => WhatsAppTemplate::query()
                ->ordered()
                ->get()
                ->map(fn (WhatsAppTemplate $template) => $this->whatsAppTemplates->payload($template))
                ->values(),
            'whatsAppCategories' => WhatsAppTemplateCategory::options(),
            'tab' => $tab,
            'profileUpdateUrl' => route('settings.profile.update'),
            'passwordUpdateUrl' => route('settings.password.update'),
            'preferencesUpdateUrl' => route('settings.preferences.update'),
            'sourceStoreUrl' => route('sources.store'),
            'whatsAppTemplateStoreUrl' => route('whatsapp-templates.store'),
            'locales' => [
                ['value' => 'id', 'label' => 'Indonesia'],
                ['value' => 'en', 'label' => 'English'],
            ],
            'themes' => [
                ['value' => 'dark'],
                ['value' => 'light'],
            ],
            'timezone' => config('app.timezone'),
            'currency' => 'IDR',
        ]);
    }

    /**
     * Perbarui profil.
     */
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()
            ->route('settings.index', ['tab' => 'profile'])
            ->with('success', __('messages.profile_updated'));
    }

    /**
     * Perbarui password.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()
            ->route('settings.index', ['tab' => 'password'])
            ->with('success', __('messages.password_updated'));
    }

    /**
     * Perbarui preferensi bahasa dan tema.
     */
    public function updatePreferences(UpdatePreferencesRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        $request->session()->put('locale', $request->validated('locale'));
        app()->setLocale($request->validated('locale'));

        return redirect()
            ->route('settings.index', ['tab' => 'preferences'])
            ->with('success', __('messages.preferences_updated'));
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\WhatsAppTemplate;
use App\Services\ReminderService;
use App\Services\WhatsAppTemplateService;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Middleware ini membagikan data Inertia ke semua halaman React.
 */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $whatsAppTemplates = app(WhatsAppTemplateService::class);

        return array_merge(parent::share($request), [
            'appName' => config('app.name', 'Codebase CRM'),
            'locale' => app()->getLocale(),
            'availableLocales' => ['id', 'en'],
            'notificationCount' => fn () => $user
                ? app(ReminderService::class)->count()
                : 0,
            'whatsAppTemplates' => fn () => $user
                ? WhatsAppTemplate::query()
                    ->active()
                    ->ordered()
                    ->get()
                    ->map(fn (WhatsAppTemplate $template) => $whatsAppTemplates->sharedPayload($template))
                    ->values()
                    ->all()
                : [],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar_url' => $user->avatar_url,
                    'locale' => $user->locale,
                    'theme' => $user->theme,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'toast' => fn () => $request->session()->get('toast'),
            ],
            'routes' => [
                'dashboard' => route('dashboard'),
                'pipeline' => route('pipeline.index'),
                'notifications' => route('notifications.index'),
                'exports' => route('exports.index'),
                'settings' => route('settings.index'),
                'passwordRequest' => route('password.request'),
                'login' => route('login'),
                'logout' => route('logout'),
                'locale' => route('locale.update'),
                'clients' => [
                    'index' => route('clients.index'),
                    'create' => route('clients.create'),
                    'checkDuplicate' => route('clients.check-duplicate'),
                ],
                'projects' => [
                    'index' => route('projects.index'),
                    'create' => route('projects.create'),
                ],
                'followUps' => [
                    'index' => route('follow-ups.index'),
                    'create' => route('follow-ups.create'),
                ],
                'proposals' => [
                    'index' => route('proposals.index'),
                    'create' => route('proposals.create'),
                ],
                'contracts' => [
                    'index' => route('contracts.index'),
                    'create' => route('contracts.create'),
                ],
                'payments' => [
                    'index' => route('payments.index'),
                ],
                'invoices' => [
                    'index' => route('invoices.index'),
                    'create' => route('invoices.create'),
                ],
                'documents' => route('documents.index'),
                'retentions' => [
                    'index' => route('retentions.index'),
                    'create' => route('retentions.create'),
                ],
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\WhatsAppTemplate\StoreWhatsAppTemplateRequest;
use App\Http\Requests\WhatsAppTemplate\UpdateWhatsAppTemplateRequest;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppTemplateService;
use Illuminate\Http\RedirectResponse;

/**
 * Controller ini menangani master template pesan WhatsApp.
 */
class WhatsAppTemplateController extends Controller
{
    public function __construct(
        private readonly WhatsAppTemplateService $templates,
    ) {}

    public function store(StoreWhatsAppTemplateRequest $request): RedirectResponse
    {
        $this->authorize('create', WhatsAppTemplate::class);

        $this->templates->create($request->validated());

        return redirect()
            ->route('settings.index', ['tab' => 'whatsapp-templates'])
            ->with('success', __('messages.whatsapp_template_created'));
    }

    public function update(UpdateWhatsAppTemplateRequest $request, WhatsAppTemplate $whatsappTemplate): RedirectResponse
    {
        $this->authorize('update', $whatsappTemplate);

        $this->templates->update($whatsappTemplate, $request->validated());

        return redirect()
            ->route('settings.index', ['tab' => 'whatsapp-templates'])
            ->with('success', __('messages.whatsapp_template_updated'));
    }

    public function destroy(WhatsAppTemplate $whatsappTemplate): RedirectResponse
    {
        $this->authorize('delete', $whatsappTemplate);

        $this->templates->delete($whatsappTemplate);

        return redirect()
            ->route('settings.index', ['tab' => 'whatsapp-templates'])
            ->with('success', __('messages.whatsapp_template_deleted'));
    }
}

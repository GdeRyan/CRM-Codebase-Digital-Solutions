<?php

namespace App\Http\Requests\WhatsAppTemplate;

use App\Enums\WhatsAppTemplateCategory;
use App\Models\WhatsAppTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi form edit template WhatsApp.
 */
class UpdateWhatsAppTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $template = $this->route('whatsappTemplate');
        $templateId = $template instanceof WhatsAppTemplate ? $template->id : null;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('whatsapp_templates', 'name')->ignore($templateId),
            ],
            'category' => ['required', Rule::enum(WhatsAppTemplateCategory::class)],
            'message' => ['required', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

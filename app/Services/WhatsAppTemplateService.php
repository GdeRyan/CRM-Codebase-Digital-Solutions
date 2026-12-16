<?php

namespace App\Services;

use App\Models\WhatsAppTemplate;

/**
 * Service ini mengatur template pesan WhatsApp.
 */
class WhatsAppTemplateService
{
    public function create(array $data): WhatsAppTemplate
    {
        return WhatsAppTemplate::create($this->attributes($data));
    }

    public function update(WhatsAppTemplate $template, array $data): WhatsAppTemplate
    {
        $template->update($this->attributes($data, $template));

        return $template->refresh();
    }

    public function delete(WhatsAppTemplate $template): void
    {
        $template->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(WhatsAppTemplate $template): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'category' => $template->category->value,
            'category_label' => $template->category->label(),
            'message' => $template->message,
            'is_active' => $template->is_active,
            'sort_order' => $template->sort_order,
            'update_url' => route('whatsapp-templates.update', $template),
            'delete_url' => route('whatsapp-templates.destroy', $template),
        ];
    }

    /**
     * Payload ringan untuk dialog kirim WhatsApp di halaman aplikasi.
     *
     * @return array<string, mixed>
     */
    public function sharedPayload(WhatsAppTemplate $template): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'category' => $template->category->value,
            'message' => $template->message,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?WhatsAppTemplate $template = null): array
    {
        return [
            'name' => trim((string) $data['name']),
            'category' => $data['category'],
            'message' => trim((string) $data['message']),
            'sort_order' => array_key_exists('sort_order', $data)
                ? (int) $data['sort_order']
                : ($template?->sort_order ?? 0),
            'is_active' => array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : ($template?->is_active ?? true),
        ];
    }
}

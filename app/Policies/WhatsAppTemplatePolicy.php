<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WhatsAppTemplate;

/**
 * Policy ini mengatur akses template pesan WhatsApp.
 */
class WhatsAppTemplatePolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, WhatsAppTemplate $whatsAppTemplate): bool
    {
        return true;
    }

    public function delete(User $user, WhatsAppTemplate $whatsAppTemplate): bool
    {
        return true;
    }
}

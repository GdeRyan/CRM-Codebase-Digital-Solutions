<?php

namespace Database\Seeders;

use App\Enums\WhatsAppTemplateCategory;
use App\Models\WhatsAppTemplate;
use Illuminate\Database\Seeder;

/**
 * Seeder template pesan WhatsApp default.
 */
class WhatsAppTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Follow Up Meeting',
                'category' => WhatsAppTemplateCategory::FollowUp->value,
                'message' => 'Halo {pic}, saya {user} dari Codebase Digital Solutions. Kami ingin menindaklanjuti komunikasi terkait proyek {project} untuk {company}. Apakah ada waktu untuk diskusi singkat hari ini?',
                'sort_order' => 1,
            ],
            [
                'name' => 'Pengiriman Proposal',
                'category' => WhatsAppTemplateCategory::Proposal->value,
                'message' => 'Halo {pic}, bersama pesan ini kami sampaikan proposal {proposal_version} untuk proyek {project} di {company} dengan total penawaran {amount}. Mohon berkenan dicek, kami siap membantu bila ada pertanyaan.',
                'sort_order' => 2,
            ],
            [
                'name' => 'Pengingat Pembayaran',
                'category' => WhatsAppTemplateCategory::Payment->value,
                'message' => 'Halo {pic}, kami ingin mengingatkan pembayaran untuk kontrak {contract_number} proyek {project} dengan nominal {amount} yang jatuh tempo {due_date}. Terima kasih.',
                'sort_order' => 3,
            ],
            [
                'name' => 'Konfirmasi Kontrak',
                'category' => WhatsAppTemplateCategory::Contract->value,
                'message' => 'Halo {pic}, dokumen kontrak {contract_number} untuk proyek {project} di {company} sudah kami siapkan. Mohon berkenan memeriksa dan menandatangani dokumen tersebut. Terima kasih.',
                'sort_order' => 4,
            ],
            [
                'name' => 'Check-in Retensi',
                'category' => WhatsAppTemplateCategory::Retention->value,
                'message' => 'Halo {pic}, kami dari Codebase Digital Solutions ingin melakukan check-in pasca-proyek {project} untuk {company}. Bagaimana kondisi sistem saat ini? Kami siap membantu bila ada kendala.',
                'sort_order' => 5,
            ],
            [
                'name' => 'Sapaan Umum',
                'category' => WhatsAppTemplateCategory::General->value,
                'message' => 'Halo {pic}, saya {user} dari Codebase Digital Solutions. Ada yang bisa kami bantu terkait {company}?',
                'sort_order' => 6,
            ],
        ];

        foreach ($templates as $template) {
            WhatsAppTemplate::updateOrCreate(
                ['name' => $template['name']],
                [
                    'category' => $template['category'],
                    'message' => $template['message'],
                    'sort_order' => $template['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }
}

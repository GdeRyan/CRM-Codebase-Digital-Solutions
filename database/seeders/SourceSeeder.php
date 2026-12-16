<?php

namespace Database\Seeders;

use App\Models\Source;
use Illuminate\Database\Seeder;

/**
 * Seeder ini membuat sumber prospek klien.
 */
class SourceSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            ['name' => 'WhatsApp', 'icon' => 'message-circle', 'color' => '#22C55E', 'sort_order' => 1],
            ['name' => 'Email', 'icon' => 'mail', 'color' => '#60A5FA', 'sort_order' => 2],
            ['name' => 'Iklan', 'icon' => 'megaphone', 'color' => '#F59E0B', 'sort_order' => 3],
            ['name' => 'Referral', 'icon' => 'users', 'color' => '#B5E61D', 'sort_order' => 4],
            ['name' => 'Media Sosial', 'icon' => 'share-2', 'color' => '#A78BFA', 'sort_order' => 5],
            ['name' => 'Website', 'icon' => 'globe', 'color' => '#38BDF8', 'sort_order' => 6],
            ['name' => 'Lainnya', 'icon' => 'more-horizontal', 'color' => '#9CA3AF', 'sort_order' => 7],
        ];

        foreach ($sources as $source) {
            Source::updateOrCreate(
                ['name' => $source['name']],
                $source + ['is_active' => true],
            );
        }
    }
}

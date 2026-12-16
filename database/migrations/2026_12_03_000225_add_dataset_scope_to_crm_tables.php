<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel CRM yang datanya dipisahkan per dataset demo dan data asli.
     *
     * @var array<int, string>
     */
    private const CRM_TABLES = [
        'companies',
        'company_pics',
        'company_status_logs',
        'projects',
    ];

    /**
     * Email akun demo yang datanya dipisahkan dari data asli.
     */
    private const DEMO_EMAIL = 'admin@codebase.test';

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
        });

        foreach (self::CRM_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('is_demo')->default(false);
                $table->index('is_demo');
            });
        }

        $this->backfillDemoDataset();
    }

    public function down(): void
    {
        foreach (self::CRM_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropIndex(['is_demo']);
                $table->dropColumn('is_demo');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_demo');
        });
    }

    /**
     * Tandai data demo lama berdasarkan akun demo.
     */
    private function backfillDemoDataset(): void
    {
        $demoId = DB::table('users')
            ->where('email', self::DEMO_EMAIL)
            ->value('id');

        if ($demoId === null) {
            return;
        }

        DB::table('users')
            ->where('id', $demoId)
            ->update(['is_demo' => true]);

        $companyIds = DB::table('companies')
            ->where('created_by', $demoId)
            ->pluck('id');

        if ($companyIds->isEmpty()) {
            return;
        }

        DB::table('companies')
            ->whereIn('id', $companyIds)
            ->update(['is_demo' => true]);

        foreach (['company_pics', 'company_status_logs', 'projects'] as $tableName) {
            DB::table($tableName)
                ->whereIn('company_id', $companyIds)
                ->update(['is_demo' => true]);
        }
    }
};

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder ini membuat akun superadmin.
 * Akun dipakai untuk login aplikasi.
 * Kredensial wajib diganti di produksi.
 */
class UserSeeder extends Seeder
{
    /**
     * Email akun superadmin utama.
     */
    public const ADMIN_EMAIL = 'codebasedigitalsolutions@gmail.com';

    /**
     * Password akun superadmin utama.
     */
    public const ADMIN_PASSWORD = 'CodebaseSoftware@crm2026';

    /**
     * Email akun superadmin tambahan.
     */
    public const RYAN_EMAIL = 'gderyanchips@gmail.com';

    /**
     * Password akun superadmin tambahan.
     */
    public const RYAN_PASSWORD = 'codebaseryan07@yan';

    /**
     * Jalankan seeder akun superadmin.
     */
    public function run(): void
    {
        foreach ($this->accounts() as $account) {
            $user = User::withTrashed()
                ->where('email', $account['email'])
                ->first();

            $attributes = [
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => Hash::make($account['password']),
                'locale' => 'id',
                'theme' => 'dark',
                'is_active' => true,
                'is_demo' => false,
            ];

            if ($user !== null) {
                $user->forceFill($attributes + ['deleted_at' => null])->save();

                continue;
            }

            User::create($attributes);
        }
    }

    /**
     * Daftar akun superadmin yang dibuat seeder.
     *
     * @return array<int, array{name: string, email: string, password: string}>
     */
    private function accounts(): array
    {
        return [
            [
                'name' => 'Superadmin',
                'email' => self::ADMIN_EMAIL,
                'password' => self::ADMIN_PASSWORD,
            ],
            [
                'name' => 'Superadmin Ryan',
                'email' => self::RYAN_EMAIL,
                'password' => self::RYAN_PASSWORD,
            ],
        ];
    }
}

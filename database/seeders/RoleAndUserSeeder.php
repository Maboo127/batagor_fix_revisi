
<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $customerRole = Role::query()->updateOrCreate(['name' => 'customer'], [
            'display_name' => 'User / Pelanggan',
            'description' => 'Role dasar pelanggan website.',
            'default_permissions' => [],
        ]);

        $ownerRole = Role::query()->updateOrCreate(['name' => Role::OWNER], [
            'display_name' => 'Pemilik',
            'description' => 'Akses penuh pemantauan pesanan, keuangan, audit log, dan pengaturan usaha.',
            'default_permissions' => [
                'view_financials' => true,
                'view_audit_logs' => true,
                'manage_settings' => true,
                'manage_products' => true,
                'manage_orders' => true,
                'manage_inventory' => true,
                'manage_purchases' => true,
                'manage_expenses' => true,
            ],
        ]);

        // Password awal pemilik diambil dari environment.
        $ownerPassword = env('OWNER_INITIAL_PASSWORD');

        if (empty($ownerPassword)) {
            throw new \RuntimeException(
                'OWNER_INITIAL_PASSWORD belum dikonfigurasi.'
            );
        }

        User::query()->updateOrCreate(['username' => 'pakno'], [
            'name' => 'Pak No',
            'email' => '1001@pakno.internal',
            'phone' => '081234567890',
            'role_id' => $ownerRole->id,
            'password' => Hash::make($ownerPassword),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Akun Admin lama dinonaktifkan dan dipindahkan ke role pelanggan.
        User::query()->where('username', 'admin')->update([
            'role_id' => $customerRole->id,
            'is_active' => false,
        ]);
    }
}

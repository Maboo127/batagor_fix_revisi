<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        $customer = DB::table('roles')->where('name', 'customer')->first();
        if (! $customer) {
            $customerId = DB::table('roles')->insertGetId([
                'name' => 'customer',
                'display_name' => 'User / Pelanggan',
                'description' => 'Role dasar pelanggan website.',
                'default_permissions' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $customerId = $customer->id;
        }

        $obsoleteRoleIds = DB::table('roles')->whereNotIn('name', ['customer', 'owner'])->pluck('id');
        if ($obsoleteRoleIds->isNotEmpty()) {
            DB::table('users')->whereIn('role_id', $obsoleteRoleIds)->update([
                'role_id' => $customerId,
                'is_active' => false,
            ]);
            DB::table('roles')->whereIn('id', $obsoleteRoleIds)->delete();
        }

        DB::table('users')->where('username', 'pakno')->update([
            'password' => Hash::make('#8471'),
            'is_active' => true,
        ]);
    }

    public function down(): void
    {
        // Intentionally no destructive rollback: preserve accounts and audit history.
    }
};

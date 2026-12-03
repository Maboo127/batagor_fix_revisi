<?php

namespace Database\Seeders;

use App\Models\BusinessSetting;
use Illuminate\Database\Seeder;

class BusinessSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'business_name', 'value' => 'Batagor & Siomay Pak No', 'type' => 'string', 'group' => 'identity', 'label' => 'Nama Usaha'],
            ['key' => 'owner_name', 'value' => 'Pak No / Julianto', 'type' => 'string', 'group' => 'identity', 'label' => 'Nama Pemilik'],
            ['key' => 'business_address', 'value' => 'Jl. Karangrejo Raya No. 84, RT.02/RW.02', 'type' => 'string', 'group' => 'identity', 'label' => 'Alamat Usaha'],
            ['key' => 'business_phone', 'value' => '0812-3456-7890', 'type' => 'string', 'group' => 'identity', 'label' => 'Nomor Telepon / WhatsApp'],
            ['key' => 'business_email', 'value' => 'halo@batagorpakno.test', 'type' => 'string', 'group' => 'identity', 'label' => 'Email Kontak'],
            ['key' => 'business_description', 'value' => 'Batagor & Siomay ikan tenggiri pilihan racikan Pak No dengan bumbu kacang khas yang gurih, hangat, dan higienis setiap hari.', 'type' => 'text', 'group' => 'identity', 'label' => 'Deskripsi Singkat Usaha'],
            ['key' => 'operational_hours', 'value' => json_encode([
                'weekday' => '09:00 - 21:00 WIB',
                'weekend' => '08:30 - 21:30 WIB',
                'status' => 'Buka Setiap Hari',
            ], JSON_UNESCAPED_UNICODE), 'type' => 'json', 'group' => 'operations', 'label' => 'Jam Operasional'],
            ['key' => 'is_store_open', 'value' => '1', 'type' => 'boolean', 'group' => 'operations', 'label' => 'Status Toko Buka'],
            ['key' => 'queue_prefix', 'value' => 'A', 'type' => 'string', 'group' => 'operations', 'label' => 'Awalan Nomor Antrean'],
            ['key' => 'default_theme', 'value' => 'light', 'type' => 'string', 'group' => 'theme', 'label' => 'Tema Default Website'],
            ['key' => 'allow_bulk_dp', 'value' => '1', 'type' => 'boolean', 'group' => 'policy', 'label' => 'Izinkan DP Pesanan Besar'],
            ['key' => 'bulk_dp_percentage', 'value' => '50', 'type' => 'integer', 'group' => 'policy', 'label' => 'Persentase Minimum DP (%)'],
            ['key' => 'additional_fee_amount', 'value' => '0', 'type' => 'integer', 'group' => 'policy', 'label' => 'Biaya Tambahan Layanan'],
            ['key' => 'confirmation_token_ttl_minutes', 'value' => '180', 'type' => 'integer', 'group' => 'policy', 'label' => 'Masa Berlaku QR Konfirmasi (Menit)'],
        ];

        foreach ($settings as $item) {
            BusinessSetting::query()->updateOrCreate(
                ['key' => $item['key']],
                [
                    'value' => $item['value'],
                    'type' => $item['type'],
                    'group' => $item['group'],
                    'label' => $item['label'],
                ]
            );
        }

        BusinessSetting::clearCache();
    }
}

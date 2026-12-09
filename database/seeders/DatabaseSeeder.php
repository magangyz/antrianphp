<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\QueueState;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        QueueState::query()->firstOrCreate(['id' => 1], [
            'current_queue' => '-',
            'next_number' => 1,
            'total_queue' => 0,
            'processed_queue' => 0,
            'remaining_queue' => 0,
            'queue_note' => config('antrian.queue_note'),
        ]);

        $defaults = [
            'instansi_name' => config('antrian.institution'),
            'running_text' => config('antrian.running_text'),
            'logo_path' => config('antrian.logo_path'),
            'slides' => json_encode(config('antrian.slides'), JSON_UNESCAPED_SLASHES),
            'admin_password_hash' => Hash::make(config('antrian.admin_password')),
        ];

        foreach ($defaults as $key => $value) {
            AppSetting::query()->firstOrCreate(
                ['setting_key' => $key],
                ['setting_value' => $value]
            );
        }
    }
}

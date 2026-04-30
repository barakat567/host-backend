<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Employee;
use App\Models\Service;
use App\Models\ServiceZone;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'مدير النظام',
            'email' => 'admin@host.com',
            'mobile' => '0500000001',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        // Default service zones
        $zone = ServiceZone::create(['name' => 'المنطقة الوسطى', 'region' => 'الرياض']);

        // Sample client
        $clientUser = User::create([
            'name' => 'فندق الواحة',
            'email' => 'client@host.com',
            'mobile' => '0500000002',
            'role' => 'client',
            'password' => bcrypt('password'),
        ]);

        $client = Client::create([
            'user_id' => $clientUser->id,
            'facility_name' => 'فندق الواحة',
            'region' => 'الرياض',
            'city' => 'الرياض',
            'district' => 'العليا',
            'units_count' => 3,
            'services' => ['food', 'laundry', 'pharmacy'],
            'whatsapp_number' => '0500000002',
        ]);

        // Sample units
        for ($i = 1; $i <= 3; $i++) {
            Unit::create([
                'client_id' => $client->id,
                'unit_number' => "10{$i}",
                'floor' => '1',
                'status' => 'available',
            ]);
        }

        // Sample employee
        $empUser = User::create([
            'name' => 'أحمد المندوب',
            'email' => 'employee@host.com',
            'mobile' => '0500000003',
            'role' => 'employee',
            'password' => bcrypt('password'),
        ]);

        Employee::create([
            'user_id' => $empUser->id,
            'identity_no' => '1234567890',
            'nationality' => 'سعودي',
            'department' => 'food',
            'zone_id' => $zone->id,
        ]);

        // Default services
        $services = [
            ['name' => 'Food', 'name_ar' => 'طعام', 'type' => 'food', 'base_price' => 0],
            ['name' => 'Laundry', 'name_ar' => 'مغسلة', 'type' => 'laundry', 'base_price' => 20],
            ['name' => 'Pharmacy', 'name_ar' => 'صيدلية', 'type' => 'pharmacy', 'base_price' => 0],
            ['name' => 'Market', 'name_ar' => 'ماركت', 'type' => 'market', 'base_price' => 0],
            ['name' => 'Cleaning', 'name_ar' => 'تنظيف', 'type' => 'cleaning', 'base_price' => 50],
            ['name' => 'Maintenance', 'name_ar' => 'صيانة', 'type' => 'maintenance', 'base_price' => 0],
        ];

        foreach ($services as $service) {
            Service::create($service);
        }
    }
}

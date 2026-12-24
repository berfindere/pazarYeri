<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 1 admin, 5 satıcı ve 20 müşteri. Şifreler config/shop.php içindeki demo_password değeridir.
 */
class UserSeeder extends Seeder
{
    private const STORES = ['Teknoloji Durağı', 'Moda Sokağı', 'Evim Güzel', 'Kitap Limanı', 'Spor Dünyası'];

    public function run(): void
    {
        $password = Hash::make((string) config('shop.demo_password'));

        User::factory()
            ->create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => $password])
            ->assignRole(UserRole::Admin);

        foreach (self::STORES as $index => $store) {
            $user = User::factory()->create([
                'name' => $store.' Yetkilisi',
                'email' => 'satici'.($index + 1).'@example.com',
                'password' => $password,
            ]);

            Seller::factory()->for($user)->create([
                'store_name' => $store,
                'slug' => Str::slug($store),
            ]);
        }

        foreach (range(1, 20) as $number) {
            $user = User::factory()->create([
                'email' => "musteri{$number}@example.com",
                'password' => $password,
                'created_at' => now()->subDays(60 + $number),
            ]);
            $user->assignRole(UserRole::Customer);

            Address::factory()->for($user)->default()->create();
        }
    }
}

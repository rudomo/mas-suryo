<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Kondisi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Suryo Arianto',
            'email' => 'suryo@ponorogo.go.id',
            'password' => Hash::make('123'),
        ]);

        $items = [
            'Baik',
            'Rusak',
            'Rusak Total',
            'Hilang',
        ];

        foreach ($items as $kondisi) {
            Kondisi::create([
                'kondisi' => $kondisi,
            ]);
        }
        $this->call([
            RolesAndPermissionsSeeder::class,
            KodeFormatSeeder::class,
            KodeFormatBastSeeder::class,
            KodeFormatKehilanganSeeder::class,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $admin = User::factory()->create([
            'name' => 'Yoeri Boven',
            'email' => 'yoeri@yoeri.me',
        ]);

        $admin->currentTeam()->update(['name' => 'Yoeri\'s Team']);
    }
}

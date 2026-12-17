<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Local demo account. Do not seed this on a public server.
     *   email:    demo@focusflow.com
     *   password: password123
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@focusflow.com'],
            ['name' => 'Demo', 'password' => 'password123', 'timezone' => config('focusflow.default_timezone', 'UTC')],
        );

        $user->settings();

        foreach ([['Work', '#171717'], ['Study', '#397A36'], ['Personal', '#C6FF35']] as [$name, $color]) {
            Category::firstOrCreate(['user_id' => $user->id, 'name' => $name], ['color' => $color]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CreatorSeeder extends Seeder
{
    /**
     * Seed akun creator untuk mengakses fitur Creator Studio.
     * Role sengaja tidak dimasukkan ke $fillable pada model User agar tidak bisa diisi lewat register.
     */
    public function run(): void
    {
        $creator = User::firstOrNew(['email' => 'creator@flipplay.test']);
        $creator->name = 'FlipPlay Creator';
        $creator->username = 'creator_flipplay';
        $creator->password = 'creator123';
        $creator->subscription_plan = 'Creator';
        $creator->role = 'creator';
        $creator->save();
    }
}


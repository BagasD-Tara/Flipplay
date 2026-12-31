<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class FlipPlaySeeder extends Seeder
{
    /**
     * Seed initial FlipPlay media catalog and users from Modul 3.
     */
    public function run(): void
    {
        $mediaItems = [
            [
                'title' => "Frieren: Beyond Journey's End",
                'media_type' => 'Streaming Video',
                'category' => 'Anime',
                'genre' => 'Adventure, Fantasy',
                'release_year' => 2023,
                'rating' => 9.3,
                'synopsis' => 'Kisah penyihir elf Frieren setelah mengalahkan Raja Iblis bersama kelompok pahlawan.',
                'available' => true,
                'total_episodes' => 28,
                'duration_minutes' => 24,
                'studio' => 'Madhouse',
            ],
            [
                'title' => 'Moving',
                'media_type' => 'Streaming Video',
                'category' => 'Drama',
                'genre' => 'Action, Supernatural',
                'release_year' => 2023,
                'rating' => 8.8,
                'synopsis' => 'Sekelompok remaja dengan kekuatan super tersembunyi berusaha melindungi keluarga mereka.',
                'available' => true,
                'total_episodes' => 20,
                'duration_minutes' => 50,
                'studio' => 'Studio&New',
            ],
            [
                'title' => 'Blue Lock',
                'media_type' => 'Digital Reading',
                'category' => 'Manga',
                'genre' => 'Sports, Thriller',
                'release_year' => 2018,
                'rating' => 8.6,
                'synopsis' => 'Program pelatihan ekstrem untuk menciptakan striker sepak bola terbaik di Jepang.',
                'available' => true,
                'author' => 'Muneyuki Kaneshiro',
                'total_chapters' => 275,
                'publisher' => 'Kodansha',
            ],
            [
                'title' => 'Chainsaw Man',
                'media_type' => 'Digital Reading',
                'category' => 'Manga',
                'genre' => 'Action, Dark Fantasy',
                'release_year' => 2018,
                'rating' => 8.7,
                'synopsis' => 'Pemuda bernama Denji bergabung dengan pemburu iblis setelah menyatu dengan Pochita.',
                'available' => true,
                'author' => 'Tatsuki Fujimoto',
                'total_chapters' => 180,
                'publisher' => 'Shueisha',
            ],
            [
                'title' => 'Classroom of the Elite',
                'media_type' => 'Digital Reading',
                'category' => 'Light Novel',
                'genre' => 'Psychological, School',
                'release_year' => 2015,
                'rating' => 8.9,
                'synopsis' => 'Kiyotaka Ayanokoji menavigasi persaingan ketat di SMA Koudo Ikusei.',
                'available' => true,
                'author' => 'Syougo Kinugasa',
                'total_chapters' => 120,
                'publisher' => 'MF Bunko J',
            ],
            [
                'title' => 'Solo Leveling: Arise Season 2',
                'media_type' => 'Streaming Video',
                'category' => 'Anime',
                'genre' => 'Action, Fantasy',
                'release_year' => 2025,
                'rating' => 8.7,
                'synopsis' => 'Kelanjutan perjalanan Sung Jinwoo sebagai Shadow Monarch.',
                'available' => false,
                'total_episodes' => 13,
                'duration_minutes' => 24,
                'studio' => 'A-1 Pictures',
            ],
        ];

        $seededMedia = [];
        foreach ($mediaItems as $item) {
            $seededMedia[$item['title']] = Media::updateOrCreate(
                ['title' => $item['title']],
                $item
            );
        }

        $user1 = User::updateOrCreate(
            ['username' => 'rina_pratama'],
            [
                'name' => 'Rina Pratama',
                'email' => 'rina@flipplay.test',
                'password' => 'password123',
                'subscription_plan' => 'Premium',
            ]
        );

        $user2 = User::updateOrCreate(
            ['username' => 'budi_santoso'],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@flipplay.test',
                'password' => 'password123',
                'subscription_plan' => 'Free',
            ]
        );

        $user1->collection()->syncWithoutDetaching([
            $seededMedia["Frieren: Beyond Journey's End"]->id,
            $seededMedia['Blue Lock']->id,
        ]);

        $user2->collection()->syncWithoutDetaching([
            $seededMedia['Moving']->id,
        ]);
    }
}


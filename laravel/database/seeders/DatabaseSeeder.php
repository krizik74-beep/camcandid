<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $event = Event::updateOrCreate(
            ['id' => '01a0bbd0-8124-701f-9aa2-e7d3eca1df95'],
            [
                'title' => 'The Wedding of',
                'hosts' => 'Dimas & Devi',
                'date' => '28 November 2026',
                'venue' => 'Plataran Hutan Kota, Senayan, Jakarta',
                'description' => 'Abadikan tawa, haru, dan setiap momen spontan kita malam ini. Semua foto langsung tayang di layar proyektor!',
                'hashtag' => '#DimasDeviStory',
                'max_photos_per_guest' => 10,
                'allow_gallery_upload' => true,
                'default_frame_style' => 'polaroid',
                'frame_caption' => 'Dimas & Devi • 28.11.2026',
                'cover_image' => '/dimas_devi_clean.jpg',
            ]
        );

        User::updateOrCreate(
            ['username' => 'admin-dimas-devi'],
            [
                'name' => 'Dimas & Devi (Host)',
                'email' => 'host@candidcam.local',
                'password' => 'admin123',
                'role' => 'admin',
                'event_id' => $event->id,
                'photos_remaining' => 999,
                'session_token' => 'host-admin-token',
                'last_active_at' => now(),
            ]
        );

        $seedGuests = [
            [
                'name' => 'Bima & Tania',
                'username' => 'bima-tania',
                'photo_id' => 'p-1',
                'photo_url' => 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc?auto=format&fit=crop&w=800&q=80',
                'caption' => 'Happy wedding Dimas & Devi! Dansa pertama kalian romantis banget 🥺✨',
                'filter' => 'kodak90s',
                'frame_style' => 'polaroid',
                'likes' => 24,
                'minutes_ago' => 45,
            ],
            [
                'name' => 'Geng Meja 4',
                'username' => 'geng-meja-4',
                'photo_id' => 'p-2',
                'photo_url' => 'https://images.unsplash.com/photo-1520854221256-17451cc331bf?auto=format&fit=crop&w=800&q=80',
                'caption' => 'Cheers to the newly weds! Makanan dessert-nya juara!',
                'filter' => 'golden_hour',
                'frame_style' => 'film35mm',
                'likes' => 19,
                'minutes_ago' => 32,
            ],
            [
                'name' => 'Jessica Anastasia',
                'username' => 'jessica-anastasia',
                'photo_id' => 'p-3',
                'photo_url' => 'https://images.unsplash.com/photo-1544077960-604201fe74bc?auto=format&fit=crop&w=800&q=80',
                'caption' => 'Devi cantik banget ya ampun dress-nya beneran timeless!',
                'filter' => 'fuji_clean',
                'frame_style' => 'editorial',
                'likes' => 31,
                'minutes_ago' => 20,
            ],
            [
                'name' => 'Reza Pratama',
                'username' => 'reza-pratama',
                'photo_id' => 'p-4',
                'photo_url' => 'https://images.unsplash.com/photo-1583939003579-730e3918a45a?auto=format&fit=crop&w=800&q=80',
                'caption' => 'Dimas waktu lempar bunga tegang tapi seru pol haha!',
                'filter' => 'vintage_warm',
                'frame_style' => 'polaroid',
                'likes' => 15,
                'minutes_ago' => 10,
            ],
            [
                'name' => 'Uncle Hendra & Auntie',
                'username' => 'uncle-hendra',
                'photo_id' => 'p-5',
                'photo_url' => 'https://images.unsplash.com/photo-1532712938310-34cb3982ef74?auto=format&fit=crop&w=800&q=80',
                'caption' => 'Semoga langgeng hingga kakek nenek dan dilimpahi kebahagiaan.',
                'filter' => 'bw_noir',
                'frame_style' => 'gold_luxury',
                'likes' => 27,
                'minutes_ago' => 5,
            ],
        ];

        foreach ($seedGuests as $item) {
            $guest = User::updateOrCreate(
                ['username' => $item['username']],
                [
                    'name' => $item['name'],
                    'role' => 'guest',
                    'event_id' => $event->id,
                    'photos_remaining' => 9,
                    'session_token' => Str::random(40),
                    'last_active_at' => now()->subMinutes($item['minutes_ago']),
                ]
            );

            Photo::updateOrCreate(
                ['id' => $item['photo_id']],
                [
                    'event_id' => $event->id,
                    'user_id' => $guest->id,
                    'guest_name' => $guest->name,
                    'photo_url' => $item['photo_url'],
                    'caption' => $item['caption'],
                    'filter' => $item['filter'],
                    'frame_style' => $item['frame_style'],
                    'likes' => $item['likes'],
                    'created_at' => now()->subMinutes($item['minutes_ago']),
                    'updated_at' => now()->subMinutes($item['minutes_ago']),
                ]
            );
        }
    }
}

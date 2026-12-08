<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidCamTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_user_can_enter_with_name_and_upload_photo(): void
    {
        Storage::fake('public');

        $event = Event::create([
            'id' => 'test-event-1',
            'title' => 'The Wedding of',
            'hosts' => 'Dimas & Devi',
            'date' => '28 November 2026',
            'venue' => 'Jakarta',
            'max_photos_per_guest' => 10,
            'allow_gallery_upload' => true,
            'default_frame_style' => 'polaroid',
        ]);

        // Enter with guest name
        $enterResp = $this->postJson('/api/users/enter', [
            'name' => 'Rina Kusuma',
            'eventId' => $event->id,
        ]);

        $enterResp->assertOk()
            ->assertJsonPath('user.name', 'Rina Kusuma')
            ->assertJsonPath('user.photosRemaining', 10);

        $token = $enterResp->json('user.sessionToken');
        $user = User::where('name', 'Rina Kusuma')->firstOrFail();
        $this->assertEquals('guest', $user->role);

        // Upload photo
        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $photoResp = $this->withHeader('X-Guest-Token', $token)->postJson('/api/photos', [
            'eventId' => $event->id,
            'guestName' => 'Rina Kusuma',
            'photoUrl' => $tinyPng,
            'caption' => 'Momen bahagia!',
            'filter' => 'kodak90s',
            'frameStyle' => 'polaroid',
        ]);

        $photoResp->assertCreated()
            ->assertJsonPath('photosRemaining', 9)
            ->assertJsonPath('photo.guestName', 'Rina Kusuma');

        $photo = Photo::firstOrFail();
        Storage::disk('public')->assertExists($photo->photo_path);

        // Toggle like
        $likeResp = $this->withHeader('X-Guest-Token', $token)->postJson("/api/photos/{$photo->id}/like");
        $likeResp->assertOk()->assertJsonPath('likes', 0)->assertJsonPath('likedByMe', false);

        // Dashboard routes render
        $this->get('/dashboard')->assertOk()->assertSee('Rina Kusuma');
        $this->get('/dashboard/users')->assertOk()->assertSee('Rina Kusuma');
        $this->get('/dashboard/photos')->assertOk()->assertSee('Momen bahagia!');
        $this->get('/dashboard/events')->assertOk()->assertSee('Dimas & Devi');
    }
}

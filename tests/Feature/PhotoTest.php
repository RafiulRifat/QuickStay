<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_rejects_non_image_upload_before_updating_the_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/profile/store', [
            'photo' => UploadedFile::fake()->create('sample.txt', 1, 'text/plain'),
        ])->assertSessionHasErrors('photo');
        $this->assertNull($user->fresh()->photo);
    }
}

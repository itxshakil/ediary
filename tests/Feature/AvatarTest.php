<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AvatarTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function profiles_without_a_photo_get_a_local_initials_avatar(): void
    {
        $user = User::factory()->create(['username' => 'janedoe']);
        $user->profile->update(['name' => 'Jane Doe']);

        $image = $user->fresh()->profile->image;

        $this->assertStringStartsWith('data:image/svg+xml,', $image);
        $this->assertStringNotContainsString('ui-avatars', $image);
        $this->assertStringContainsString('JD', rawurldecode($image));
    }

    #[Test]
    public function initials_avatars_are_stable_and_escape_names(): void
    {
        $user = User::factory()->create();
        $user->profile->update(['name' => '<script>x</script> Smith']);

        $first = $user->fresh()->profile->image;

        $this->assertSame($first, $user->fresh()->profile->image);
        $this->assertStringNotContainsString('<script', rawurldecode($first));
    }

    #[Test]
    public function generated_usernames_get_letter_initials(): void
    {
        $user = User::factory()->create(['username' => 'calm-willow-2006']);

        $this->assertSame('calm-willow-2006', $user->profile->name);
        $this->assertStringContainsString('>CW<', rawurldecode($user->fresh()->profile->image));
    }

    #[Test]
    public function pages_do_not_load_third_party_avatars(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get('/home')->assertOk()->assertDontSee('ui-avatars.com');
    }

    #[Test]
    public function the_replaced_photo_is_deleted(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $upload = fn () => $this->actingAs($user->fresh())->post("/api/users/{$user->username}/avatar", ['image' => UploadedFile::fake()->image('a.png')])->assertOk()->getContent();

        $first = $upload();
        Storage::disk('public')->assertExists($first);
        $second = $upload();

        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }
}

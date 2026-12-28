<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\User;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SearchTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_search_for_users(): void
    {
        User::factory()->create(['username' => 'johndoe']);
        User::factory()->create(['username' => 'janedoe']);

        $response = $this->get('/search?q=john');

        $response->assertStatus(200);
        $response->assertSee('johndoe');
        $response->assertDontSee('janedoe');
    }

    #[Test]
    public function people_are_found_by_display_name_but_never_by_email(): void
    {
        $user = User::factory()->create(['username' => 'johndoe', 'email' => 'hidden-address@example.com']);
        $user->profile->update(['name' => 'Jonathan Doe']);

        $this->get('/search?q=Jonathan')->assertOk()->assertSee('johndoe');
        $this->get('/search?q=hidden-address')->assertOk()->assertDontSee('johndoe');
    }

    #[Test]
    public function results_name_the_search_and_count_only_public_entries(): void
    {
        $user = User::factory()->create(['username' => 'johndoe']);
        Diary::factory()->create(['user_id' => $user->id, 'privacy' => 'public']);
        Diary::factory()->count(2)->create(['user_id' => $user->id, 'privacy' => 'private']);

        $this->get('/search?q=john')->assertSeeTextInOrder(['Found', '1', 'person matching “john”', '1', 'public entry'])
            ->assertDontSeeText('class=');
    }

    #[Test]
    public function the_404_page_only_promises_people(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSeeHtml('placeholder="Search people…"');
    }

    #[Test]
    public function it_shows_random_users_when_search_query_is_empty(): void
    {
        User::factory()->count(5)->create();

        $response = $this->get('/search');

        $response->assertStatus(200);
    }
}

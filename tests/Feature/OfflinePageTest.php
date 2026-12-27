<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class OfflinePageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_offers_a_form_and_holds_nothing_personal(): void
    {
        $user = User::factory()->create(['username' => 'secret-name', 'email' => 'secret@example.com']);

        // It is stored on the device and shown to whoever opens the app next.
        $this->actingAs($user)->get('/offline')->assertOk()
            ->assertSeeHtml('data-offline-page')
            ->assertSeeHtml('data-entry-form="offline"')
            ->assertSeeHtml('name="entry"')
            ->assertSeeHtml('content="noindex"')
            ->assertDontSee('secret')
            ->assertDontSee('data-signed-in')
            ->assertDontSee('csrf-token');
    }

    #[Test]
    public function saving_tells_the_page_which_kept_text_to_clear(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->followingRedirects()->post('/diaries', ['entry' => 'Hello'])->assertSeeHtml('data-entry-saved="new"');
        $this->get('/home')->assertDontSeeHtml('data-entry-saved');

        $this->followingRedirects()->put(route('diary.update', $user->diaries()->sole()), ['entry' => 'Hi'])->assertSeeHtml('data-entry-saved="edit"');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class TryWritingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_can_write_before_signing_up_without_sending_their_text(): void
    {
        $html = (string) $this->get('/write?prompt=What+made+you+smile')
            ->assertOk()
            ->assertSeeHtml('value="What made you smile"')
            ->assertSeeHtml('data-entry-form="guest"')
            ->assertSeeHtml('<link rel="canonical" href="' . url('/write') . '" />')
            ->getContent();

        // Named fields would end up in the sign-up URL.
        $this->assertStringNotContainsString('name="entry"', $html);
        $this->assertStringNotContainsString('name="title"', $html);
    }

    #[Test]
    public function signing_up_from_there_opens_the_entry_form(): void
    {
        $this->get('/register?next=' . urlencode(route('diary.create', absolute: false)))->assertOk()->assertSeeHtml('data-draft-note');

        $this->post('/register', ['email' => 'new@example.com', 'password' => 'a-long-password'])->assertRedirect(route('diary.create'));
    }

    #[Test]
    public function signed_in_writers_get_the_real_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/write?prompt=Hello')
            ->assertRedirect(route('diary.create', ['prompt' => 'Hello']));
    }

    #[Test]
    public function a_share_the_service_worker_missed_asks_to_try_again_and_keeps_nothing(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/share', ['text' => 'Shared words'])
            ->assertRedirect(route('diary.create'))
            ->assertSessionHas('error')
            ->assertSessionMissing('_old_input');
    }

    #[Test]
    public function llms_txt_describes_the_public_pages_in_plain_text(): void
    {
        $response = $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $this->assertStringStartsWith('# Ediary', (string) $response->getContent());
        $response->assertSeeHtml('(' . url('blogs/diary-entry-examples') . ')')->assertSeeHtml('(' . url('journal-prompts/gratitude') . ')')->assertSeeHtml("\n## Guides\n\n- [");
    }
}

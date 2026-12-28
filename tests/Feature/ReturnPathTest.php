<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * People come back to where they were: after logging in, and after editing an entry.
 */
final class ReturnPathTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function unsafePaths(): array
    {
        return [
            'another site' => ['https://evil.example/diaries'],
            'protocol-relative' => ['//evil.example'],
            'backslashes' => ['/\\evil.example'],
            'a page that is not offered' => ['/logout'],
            'a disguised path' => ['/diaries/../logout'],
        ];
    }

    #[Test]
    public function logging_in_to_comment_returns_to_the_entry(): void
    {
        $user = User::factory()->create(['password' => Hash::make('my-password')]);
        $diary = Diary::factory()->create(['user_id' => User::factory()->create()->id, 'privacy' => 'public']);
        $path = route('diary.public', $diary, absolute: false);
        $login = route('login', ['next' => $path]);

        $this->get($path)->assertSeeHtml('href="' . e($login) . '"')->assertSeeHtml('href="' . e(route('register', ['next' => $path])) . '"');
        $this->get($login)->assertOk();

        $this->post('/login', ['login' => $user->email, 'password' => 'my-password'])->assertRedirect(url($path));
    }

    #[Test]
    public function a_guest_can_log_in_to_follow_someone(): void
    {
        $writer = User::factory()->create(['username' => 'janedoe']);

        $this->get('/user/janedoe')->assertSeeHtml('href="' . e(route('login', ['next' => '/user/janedoe'])) . '"');
        $this->get(route('login', ['next' => '/user/janedoe']));

        $user = User::factory()->create(['password' => Hash::make('my-password')]);
        $this->post('/login', ['login' => $user->email, 'password' => 'my-password'])->assertRedirect(route('profile.show', $writer));
    }

    #[Test]
    #[DataProvider('unsafePaths')]
    public function logging_in_never_leads_anywhere_else(string $next): void
    {
        $user = User::factory()->create(['password' => Hash::make('my-password')]);
        $this->get(route('login', ['next' => $next]))->assertOk();

        $this->post('/login', ['login' => $user->email, 'password' => 'my-password'])->assertRedirect('/home');
    }

    #[Test]
    public function saving_or_deleting_an_entry_returns_to_the_list_it_was_opened_from(): void
    {
        $user = User::factory()->create();
        $diary = Diary::factory()->create(['user_id' => $user->id]);
        $list = '/diaries?page=2';

        $this->actingAs($user)->get(route('diary.edit', $diary), ['Referer' => url($list)])
            ->assertSeeHtml('name="return_to" value="' . $list . '"')
            ->assertSeeHtml('href="' . url($list) . '"');

        $this->put(route('diary.update', $diary), ['entry' => 'Changed.', 'return_to' => $list])->assertRedirect(url($list));
        $this->delete(route('diary.destroy', $diary), ['return_to' => $list])->assertRedirect(url($list));
    }

    #[Test]
    public function a_failed_save_remembers_the_list(): void
    {
        $user = User::factory()->create();
        $diary = Diary::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->from(route('diary.edit', $diary))->followingRedirects()
            ->put(route('diary.update', $diary), ['entry' => '', 'return_to' => '/diary/tag/work'])
            ->assertSeeHtml('name="return_to" value="/diary/tag/work"');
    }

    #[Test]
    #[DataProvider('unsafePaths')]
    public function saving_an_entry_never_leads_anywhere_else(string $path): void
    {
        $user = User::factory()->create();
        $diary = Diary::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->put(route('diary.update', $diary), ['entry' => 'Changed.', 'return_to' => $path])->assertRedirect(route('home'));
    }
}

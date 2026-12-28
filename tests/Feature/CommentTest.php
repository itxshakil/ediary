<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Comment;
use App\Diary;
use App\Enums\Privacy;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class CommentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function authenticated_user_can_comment_on_a_public_entry(): void
    {
        $diary = Diary::factory()->create([
            'user_id' => User::factory()->create()->id,
            'privacy' => Privacy::Public,
            'allow_comments' => true,
        ]);

        $this->actingAs(User::factory()->create());

        $this->post(route('diary.comment', $diary), ['comment' => 'Nice entry!'])
            ->assertStatus(302);

        $this->assertCount(1, Comment::all());
        $this->assertSame(1, $diary->fresh()->comments_count);
    }

    #[Test]
    public function commenting_requires_authentication(): void
    {
        $diary = Diary::factory()->create([
            'user_id' => User::factory()->create()->id,
            'privacy' => Privacy::Public,
        ]);

        $this->post(route('diary.comment', $diary), ['comment' => 'Nice!'])
            ->assertRedirect('/login');

        $this->assertCount(0, Comment::all());
    }

    #[Test]
    public function commenting_is_forbidden_when_the_entry_disables_comments(): void
    {
        $diary = Diary::factory()->create([
            'user_id' => User::factory()->create()->id,
            'privacy' => Privacy::Public,
            'allow_comments' => false,
        ]);

        $this->actingAs(User::factory()->create());

        $this->post(route('diary.comment', $diary), ['comment' => 'Nice!'])
            ->assertStatus(403);

        $this->assertCount(0, Comment::all());
    }

    #[Test]
    public function commenting_is_forbidden_on_an_inaccessible_private_entry(): void
    {
        $diary = Diary::factory()->create([
            'user_id' => User::factory()->create()->id,
            'privacy' => Privacy::Private,
        ]);

        $this->actingAs(User::factory()->create());

        $this->post(route('diary.comment', $diary), ['comment' => 'Nice!'])
            ->assertStatus(403);
    }

    #[Test]
    public function comment_requires_text(): void
    {
        $diary = Diary::factory()->create([
            'user_id' => User::factory()->create()->id,
            'privacy' => Privacy::Public,
        ]);

        $this->actingAs(User::factory()->create());

        $this->post(route('diary.comment', $diary), ['comment' => ''])
            ->assertSessionHasErrors('comment');
    }

    #[Test]
    public function a_comment_can_be_deleted_by_its_author_or_the_entrys_owner(): void
    {
        [$owner, $author] = User::factory()->count(2)->create();
        $diary = Diary::factory()->create(['user_id' => $owner->id, 'privacy' => Privacy::Public]);

        foreach ([$author, $owner] as $person) {
            $this->actingAs($author)->post(route('diary.comment', $diary), ['comment' => 'Oops']);
            $comment = Comment::sole();

            $this->actingAs($person)->get(route('diary.public', $diary))->assertSeeHtml('action="' . route('comment.destroy', $comment) . '"');
            $this->from(route('diary.public', $diary))->delete(route('comment.destroy', $comment))
                ->assertRedirect(route('diary.public', $diary))->assertSessionHas('success');

            $this->assertModelMissing($comment);
            $this->assertSame(0, $diary->fresh()->comments_count);
        }
    }

    #[Test]
    public function nobody_else_can_delete_a_comment(): void
    {
        [$owner, $author, $stranger] = User::factory()->count(3)->create();
        $diary = Diary::factory()->create(['user_id' => $owner->id, 'privacy' => Privacy::Public]);
        $this->actingAs($author)->post(route('diary.comment', $diary), ['comment' => 'Mine']);
        $comment = Comment::sole();

        $this->actingAs($stranger)->get(route('diary.public', $diary))->assertDontSeeHtml(route('comment.destroy', $comment));
        $this->delete(route('comment.destroy', $comment))->assertForbidden();

        $this->assertModelExists($comment);
    }

    #[Test]
    public function the_writer_decides_whether_an_entry_takes_comments(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('diary.create'))->assertSeeHtml('name="allow_comments"');

        $this->post('/diaries', ['entry' => 'Quiet please', 'privacy' => 'public', 'allow_comments' => '0']);
        $diary = Diary::sole();
        $this->assertFalse($diary->allow_comments);

        $this->put(route('diary.update', $diary), ['entry' => 'Talk to me', 'allow_comments' => '1']);
        $this->assertTrue($diary->fresh()->allow_comments);

        // Forms without the switch leave the choice alone.
        $diary->fresh()->update(['allow_comments' => false]);
        $this->put(route('diary.update', $diary), ['entry' => 'Edited']);
        $this->assertFalse($diary->fresh()->allow_comments);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Tag;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class TagNamesMigrationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function old_tags_are_renamed_and_the_same_ones_merged(): void
    {
        $user = User::factory()->create();
        [$first, $both, $last] = Diary::factory()->count(3)->create(['user_id' => $user->id]);
        $tag = fn (string $name): Tag => Tag::create(['name' => $name]);
        $first->tags()->attach($old = $tag('Morning Walk'));
        $both->tags()->attach([$old->id, $tag('morning-walk')->id]);
        $last->tags()->attach($tag('Late  Night'));
        $last->tags()->attach($tag('work'));

        $migration = require database_path('migrations/2026_12_19_140000_write_tag_names_one_way.php');
        $migration->up();
        $migration->up();

        $names = fn (Diary $diary): array => $diary->tags()->orderBy('name')->pluck('name')->all();
        $this->assertSame(['morning-walk'], $names($first));
        $this->assertSame(['morning-walk'], $names($both));
        $this->assertSame(['late-night', 'work'], $names($last));
        $this->assertSame(3, Tag::count());
    }
}

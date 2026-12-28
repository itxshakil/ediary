<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\User\DeleteAccountAction;
use App\Diary;
use App\Enums\Mood;
use App\Enums\Privacy;
use App\Support\PendingImport;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ImportTest extends TestCase
{
    use RefreshDatabase;

    private const array ENTRY = [
        'title' => 'Market day', 'entry' => 'Bought too many oranges.', 'mood' => 'happy',
        'privacy' => 'private', 'tags' => ['home', '2026'], 'created_at' => '2026-03-01T18:30:05+00:00',
    ];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function otherFiles(): array
    {
        return [
            'not JSON' => ['title,entry'],
            'cut short' => ['[{"title":"Market'],
            'empty list' => [[]],
            'something else' => [[['name' => 'Asha']]],
            'the full account download' => [['id' => 1, 'diaries' => [self::ENTRY]]],
            'only a number' => ['5'],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function damage(): array
    {
        return [
            'no text' => [['entry' => null]],
            'title is a list' => [['title' => ['a']]],
            'title too long' => [['title' => str_repeat('a', 256)]],
            'unknown mood' => [['mood' => 'sparkly']],
            'unknown privacy' => [['privacy' => 'everyone']],
            'tags as text' => [['tags' => 'home']],
            'tag too long' => [['tags' => [str_repeat('a', 192)]]],
            'no date' => [['created_at' => null]],
            'words for a date' => [['created_at' => 'yesterday']],
            'date before the form allows' => [['created_at' => '1899-01-01T00:00:00+00:00']],
        ];
    }

    #[Test]
    public function an_exported_diary_comes_back_complete_in_another_account(): void
    {
        $writer = User::factory()->create();
        $this->write($writer, 'Snow, ❄️ and "quotes"', "Line one\n\nLine two", Mood::Calm, ['walks', 'winter'], '2024-12-31 23:59:58');
        $this->write($writer, title: null, entry: 'No title, no mood', mood: null, tags: [], at: '2025-01-01 00:00:00');
        $this->write($writer, 'Born', 'From the first page of the family book.', mood: null, tags: [], at: '1899-12-31 18:30:00');
        $export = (string) $this->actingAs($writer)->get(route('diary.export'))->getContent();

        $this->actingAs($this->user);
        $this->upload($export)->assertRedirect(route('import.show'));
        $this->post(route('import.confirm'))->assertRedirect('/diaries')->assertSessionHas('success', '3 entries added to your diary.');

        $this->assertSame(json_decode($export, associative: true), json_decode((string) $this->get(route('diary.export'))->getContent(), associative: true));
    }

    #[Test]
    public function nothing_is_added_until_it_is_confirmed(): void
    {
        $this->write($this->user, 'Market day', self::ENTRY['entry'], Mood::Happy, [], '2026-03-01 18:30:05');

        $this->upload([self::ENTRY, [...self::ENTRY, 'entry' => 'Another', 'privacy' => 'public', 'created_at' => '2026-03-04T10:00:00+00:00']]);

        $this->get(route('import.show'))->assertOk()
            ->assertSeeTextInOrder(['In this file', '2 entries', 'Written', '2 Mar 2026 to 4 Mar 2026', 'Already in your diary', '1', '1 was shared and comes back as private', 'Add 1 entry']);
        $this->assertSame(1, $this->user->diaries()->count());
    }

    #[Test]
    public function importing_twice_adds_nothing_the_second_time(): void
    {
        foreach ([1, 1] as $expected) {
            $this->upload([self::ENTRY, self::ENTRY]);
            $this->post(route('import.confirm'));
            $this->assertSame($expected, $this->user->diaries()->count());
        }

        $this->upload([self::ENTRY]);
        $this->get(route('import.show'))->assertSee('You already have everything in this file.')->assertDontSee(route('import.confirm'));
    }

    #[Test]
    public function shared_entries_come_back_private(): void
    {
        $this->upload(array_map(
            static fn (Privacy $privacy): array => [...self::ENTRY, 'entry' => $privacy->value, 'privacy' => $privacy->value],
            Privacy::cases(),
        ));
        $this->post(route('import.confirm'));

        $this->assertSame([Privacy::Private], $this->user->diaries()->pluck('privacy')->unique()->all());
        $this->assertSame(4, $this->user->diaries()->count());
    }

    #[Test]
    public function tags_are_shared_with_the_entries_that_already_have_them(): void
    {
        $this->write($this->user, title: null, entry: 'Before', mood: null, tags: ['home'], at: '2026-01-01 10:00:00');

        $this->upload([self::ENTRY]);
        $this->post(route('import.confirm'));

        $this->assertDatabaseCount('tags', 2);
        $this->assertEqualsCanonicalizing(['home', '2026'], $this->user->diaries()->latest()->first()->tags->pluck('name')->all());
    }

    #[Test]
    #[DataProvider('otherFiles')]
    public function another_kind_of_file_is_refused(mixed $content): void
    {
        $this->upload($content)->assertRedirect('/settings')
            ->assertSessionHasErrors(['backup' => 'This isn\'t an Ediary export. Choose the file you got from "Export as JSON".']);

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @param array<string, mixed> $damage
     */
    #[Test]
    #[DataProvider('damage')]
    public function one_damaged_entry_refuses_the_file(array $damage): void
    {
        $this->upload([self::ENTRY, [...self::ENTRY, ...$damage]])->assertRedirect('/settings')
            ->assertSessionHasErrors(['backup' => 'Entry 2 in this file is damaged, so nothing was imported.']);

        $this->post(route('import.confirm'))->assertRedirect('/settings')->assertSessionHas('error');
        $this->assertSame(0, $this->user->diaries()->count());
    }

    #[Test]
    public function a_missing_or_huge_file_is_explained(): void
    {
        $this->post(route('import.store'))->assertSessionHasErrors(['backup' => 'Choose a file first.']);
        $this->post(route('import.store'), ['backup' => UploadedFile::fake()->create('big.json', 21 * 1024)])
            ->assertSessionHasErrors(['backup' => 'This file is larger than 20 MB, which is too big to import.']);
        $this->upload(array_fill(0, 10_001, ['entry' => 'x']))
            ->assertSessionHasErrors(['backup' => 'This file has more than 10,000 entries, which is too many to import at once.']);
    }

    #[Test]
    public function the_file_is_kept_encrypted_and_only_for_its_owner(): void
    {
        $this->upload([self::ENTRY]);

        $files = Storage::disk('local')->allFiles();
        $this->assertCount(1, $files);
        $this->assertStringNotContainsString('oranges', (string) Storage::disk('local')->get($files[0]));

        $this->actingAs(User::factory()->create())->get(route('import.show'))->assertRedirect('/settings');
    }

    #[Test]
    public function the_file_is_gone_after_confirming_cancelling_or_leaving(): void
    {
        $this->upload([self::ENTRY]);
        $this->post(route('import.confirm'));
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->upload([self::ENTRY]);
        $this->delete(route('import.destroy'))->assertRedirect('/settings');
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->upload([self::ENTRY]);
        app(DeleteAccountAction::class)->execute($this->user);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    #[Test]
    public function an_unconfirmed_file_expires(): void
    {
        $this->upload([self::ENTRY]);
        app(PendingImport::class)->prune();
        $this->get(route('import.show'))->assertOk();

        $this->travel(31)->minutes();
        $this->get(route('import.show'))->assertRedirect('/settings')->assertSessionHas('error');
        app(PendingImport::class)->prune();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    #[Test]
    public function it_needs_a_verified_account(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => null]))->post(route('import.store'))->assertRedirect(route('verification.notice'));

        auth()->logout();
        $this->get(route('import.show'))->assertRedirect(route('login'));
    }

    private function upload(mixed $content): TestResponse
    {
        $json = is_string($content) ? $content : json_encode($content, JSON_THROW_ON_ERROR);

        return $this->post(route('import.store'), ['backup' => UploadedFile::fake()->createWithContent('diary-export.json', $json)]);
    }

    /**
     * @param array<int, string> $tags
     */
    private function write(User $user, ?string $title, string $entry, ?Mood $mood, array $tags, string $at): void
    {
        /** @var Diary $diary */
        $diary = $user->diaries()->create(['title' => $title, 'entry' => $entry, 'mood' => $mood, 'privacy' => Privacy::Private]);
        $diary->forceFill(['created_at' => $at])->save();
        $diary->syncTags($tags);
    }
}

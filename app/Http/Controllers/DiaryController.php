<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Diary\ExportDiariesAction;
use App\Actions\Diary\StoreDiaryAction;
use App\Comment;
use App\Diary;
use App\Enums\Mood;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\StoreDiaryRequest;
use App\Http\Requests\UpdateDiaryRequest;
use App\Services\Diary\DiaryAnalyticsService;
use App\Services\Diary\DiaryExploreService;
use App\Services\Diary\LookBackService;
use App\Support\Analytics;
use App\Support\ReturnPath;
use App\Support\TagList;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class DiaryController extends Controller
{
    /**
     * @return LengthAwarePaginator<int, Diary>|Factory|View
     */
    public function index(Request $request): LengthAwarePaginator|Factory|View
    {
        $entries = $request->user()->diaries()->latest()->with('tags')->paginate(12);

        if ($request->expectsJson()) {
            return $entries;
        }

        return view('diary.index', ['entries' => $entries]);
    }

    public function create(Request $request): Factory|View|Application
    {
        return view('diary.create', ['prompt' => $this->prompt($request)]);
    }

    /**
     * The same form for people without an account yet; nothing they write is sent here.
     */
    public function tryWriting(Request $request): Factory|View|RedirectResponse
    {
        $prompt = $this->prompt($request);

        return $request->user() === null
            ? view('write', ['prompt' => $prompt])
            : redirect()->route('diary.create', array_filter(['prompt' => $prompt]));
    }

    public function store(StoreDiaryRequest $request, StoreDiaryAction $action, Analytics $analytics): JsonResponse|RedirectResponse
    {
        try {
            $diary = $action->execute($request->user(), $request->validated());
            $analytics->entryCreated($request->user(), source: 'web');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Entry saved successfully',
                    'data' => $diary,
                ], 201);
            }

            $day = $diary->writtenAt($request->user()->localTimezone());

            return redirect()->route('home')
                ->with('success', $day->isSameDay($request->user()->localDay()) ? 'Entry saved.' : "Saved under {$day->format($day->isSameYear($request->user()->localDay()) ? 'j F' : 'j F Y')}.")
                ->with('entry_saved', 'new');

        } catch (Throwable $throwable) {
            report($throwable);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to save entry',
                ], 500);
            }

            return back()->withErrors(['entry' => 'Failed to save entry. Please try again.'])->withInput();
        }
    }

    public function edit(Request $request, Diary $diary): Factory|View
    {
        $this->ensureOwnedBy($request, $diary);

        return view('diary.edit', [
            'entry' => $diary->load('tags'),
            'continue' => $request->boolean('continue'),
            'returnTo' => ReturnPath::afterEditing($request->old('return_to') ?? ReturnPath::fromUrl(url()->previous())),
        ]);
    }

    public function update(UpdateDiaryRequest $request, Diary $diary): RedirectResponse
    {
        $this->ensureOwnedBy($request, $diary);
        $attributes = $request->validated();

        DB::transaction(function () use ($diary, $attributes): void {
            $diary->update([
                'title' => $attributes['title'] ?? null,
                'entry' => $attributes['entry'],
                'mood' => $attributes['mood'] ?? null,
                'privacy' => $attributes['privacy'] ?? $diary->privacy,
                'allow_comments' => $attributes['allow_comments'] ?? $diary->allow_comments,
            ]);
            $diary->syncTags(TagList::parse($attributes['tags'] ?? null));
        });

        return redirect(ReturnPath::afterEditing($request->input('return_to')))->with('success', 'Entry updated.')->with('entry_saved', 'edit');
    }

    public function destroy(Request $request, Diary $diary): RedirectResponse|HttpResponse
    {
        $this->ensureOwnedBy($request, $diary);

        DB::transaction(function () use ($diary): void {
            $diary->tags()->detach();
            $diary->delete();
        });

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect(ReturnPath::afterEditing($request->input('return_to')))->with('success', 'Entry deleted.')->with('entry_saved', 'edit');
    }

    public function byTag(Request $request, string $tag): Factory|View
    {
        $entries = $request->user()
            ->diaries()
            ->whereTag($tag)
            ->orderBy('created_at', 'desc')
            ->with('tags')
            ->paginate(20);

        return view('diary.tag', [
            'entries' => $entries,
            'tag' => $tag,
        ]);
    }

    public function byMood(Request $request, Mood $mood): Factory|View
    {
        $entries = $request->user()
            ->diaries()
            ->where('mood', $mood)
            ->orderBy('created_at', 'desc')
            ->with('tags')
            ->paginate(20);

        return view('diary.mood', [
            'entries' => $entries,
            'mood' => $mood,
        ]);
    }

    public function stats(Request $request, DiaryAnalyticsService $service, LookBackService $lookBack): Factory|View
    {
        $user = $request->user();
        $entries = $user->diaries()->with('tags')->get();
        $stats = $service->stats($user, $entries);

        return view('diary.stats', [
            'stats' => $stats,
            'moodData' => $service->moodData($user),
            'canLookBack' => $lookBack->hasEnoughToSumUp($user),
        ]);
    }

    /**
     * Feeds the summary made in the writer's browser (look-back.js). Never cached: these are whole entries.
     */
    public function recent(Request $request, LookBackService $service): JsonResponse
    {
        return response()
            ->json(['entries' => $service->recent($request->user())])
            ->header('Cache-Control', 'no-store, private');
    }

    public function like(Request $request, Diary $diary): JsonResponse|RedirectResponse
    {
        if (! $diary->isVisibleTo($request->user())) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $user = $request->user();

        if ($diary->likes()->where('user_id', $user->id)->exists()) {
            $diary->likes()->where('user_id', $user->id)->delete();
            $diary->decrement('likes_count');
            $liked = false;
        } else {
            $diary->likes()->create(['user_id' => $user->id]);
            $diary->increment('likes_count');
            $liked = true;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'liked' => $liked,
                'likes_count' => $diary->likes_count,
            ]);
        }

        return back();
    }

    public function comment(StoreCommentRequest $request, Diary $diary): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $diary->isVisibleTo($user) || ! $diary->allow_comments) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $comment = $diary->comments()->create([
            'user_id' => $user->id,
            'comment' => $request->validated('comment'),
        ]);
        $diary->increment('comments_count');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'comment' => $comment->load('user.profile'),
            ]);
        }

        return back()->with('success', 'Comment posted.');
    }

    public function deleteComment(Request $request, Comment $comment): RedirectResponse|HttpResponse
    {
        abort_unless($comment->canBeDeletedBy($request->user()), Response::HTTP_FORBIDDEN);
        $diary = $comment->diary;

        DB::transaction(function () use ($comment, $diary): void {
            $comment->delete();
            $diary->forceFill(['comments_count' => $diary->comments()->count()])->save();
        });

        return $request->expectsJson()
            ? response()->noContent()
            : back()->with('success', 'Comment deleted.');
    }

    public function export(Request $request, ExportDiariesAction $action): Response
    {
        $entries = $action->toArray($request->user());
        $format = $request->query('format', 'json');

        if ($format === 'csv') {
            return $this->exportAsCsv($entries);
        }

        return response(json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), Response::HTTP_OK, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="diary-export.json"',
        ]);
    }

    public function showPublic(Request $request, Diary $diary): Factory|View
    {
        if (! $diary->isVisibleTo($request->user())) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $diary->increment('views_count');

        return view('diary.public', [
            'entry' => $diary->load(['owner.profile', 'tags', 'likes', 'comments.user.profile']),
        ]);
    }

    public function explore(DiaryExploreService $service): Factory|View
    {
        return view('diary.explore', [
            'entries' => $service->feed(),
        ]);
    }

    /**
     * Prompt pages link to the entry form with ?prompt=...; it only pre-fills the title field.
     */
    private function prompt(Request $request): string
    {
        $prompt = $request->query('prompt');

        return is_string($prompt) ? Str::limit(mb_trim($prompt), 255, '') : '';
    }

    /**
     * @param array<int, array<string, mixed>> $entries
     */
    private function exportAsCsv(array $entries): Response
    {
        $columns = ['title', 'entry', 'mood', 'privacy', 'tags', 'created_at'];

        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, $columns, escape: '\\');

        foreach ($entries as $entry) {
            $entry['tags'] = implode('|', $entry['tags']);
            fputcsv($handle, array_map(static fn ($value): string => (string) $value, $entry), escape: '\\');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, Response::HTTP_OK, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="diary-export.csv"',
        ]);
    }

    /**
     * Other people's entries answer 404 rather than 403, so their existence isn't revealed.
     */
    private function ensureOwnedBy(Request $request, Diary $diary): void
    {
        abort_unless($diary->user_id === $request->user()->id, Response::HTTP_NOT_FOUND);
    }
}

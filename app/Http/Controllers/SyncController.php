<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Diary\StoreDiaryAction;
use App\Http\Requests\StoreDiaryRequest;
use App\Support\Analytics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class SyncController extends Controller
{
    public function store(StoreDiaryRequest $request, StoreDiaryAction $action, Analytics $analytics): JsonResponse|RedirectResponse
    {
        // The entry names its writer, because someone else may be signed in on a shared device by now.
        $owner = $request->input('owner');
        abort_if($owner !== null && (string) $request->user()->id !== $owner, Response::HTTP_CONFLICT);

        try {
            $diary = $action->execute($request->user(), $request->validated());
            $analytics->entryCreated($request->user(), source: 'offline_sync');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Entry saved successfully',
                    'data' => $diary,
                ], 201);
            }

            return redirect()->route('home')->with('success', 'Entry saved successfully!');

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
}

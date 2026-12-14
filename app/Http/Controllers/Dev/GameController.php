<?php

namespace App\Http\Controllers\Dev;

use App\Enums\GameStatus;
use App\Enums\TransaksiStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dev\GameStoreRequest;
use App\Http\Requests\Dev\GameUpdateRequest;
use App\Models\Game;
use App\Models\Transaksi;
use App\Support\Media;
use App\Support\Sql;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(): View
    {
        $developer = auth()->user()->developer;
        $query = $developer->games()
            ->withCount(['transaksis' => fn ($q) => $q->where('status', TransaksiStatus::Success)])
            ->latest();
        if (is_string($q = request('q')) && $q !== '') {
            Sql::whereContains($query, 'name', $q);
        }
        $games = $query->get();
        $stats = [
            'total' => $developer->games()->count(),
            'units' => (int) $developer->games()
                ->withCount(['transaksis' => fn ($q) => $q->where('status', TransaksiStatus::Success)])
                ->get()
                ->sum('transaksis_count'),
            'revenue' => (float) Transaksi::whereIn('game_id', $developer->games()->pluck('id'))
                ->where('status', TransaksiStatus::Success)
                ->sum('total'),
        ];

        return view('developer.games.index', compact('games', 'stats'));
    }

    public function create(): View
    {
        return view('developer.games.create', ['genres' => Game::GENRES]);
    }

    public function edit(Game $game): View
    {
        abort_unless($game->developer_id === auth()->user()->developer->id, 403);

        return view('developer.games.edit', ['game' => $game->load('screenshots', 'iaps'), 'genres' => Game::GENRES]);
    }

    public function store(GameStoreRequest $request): RedirectResponse // SRS 3.1.2.4
    {
        $data = $request->validated();
        $data['description'] = str_replace(["\r\n", "\r"], "\n", $data['description']);

        $game = DB::transaction(function () use ($request, $data) {
            $game = auth()->user()->developer->games()->create([
                ...Arr::only($data, ['name', 'description', 'genre']),
                'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
                'price' => $data['price'],
                'trailer_url' => $data['trailer_url'] ?? null,
                'cover_path' => Media::store($request->file('cover'), 'covers'),
                'file_path' => Media::store($request->file('file'), 'installers'),
                'status' => GameStatus::PendingReview,
            ]);
            foreach ($request->file('screenshots', []) as $i => $shot) {
                $game->screenshots()->create(['path' => Media::store($shot, 'screenshots'), 'sort' => $i]);
            }

            return $game;
        });

        return redirect()->route('dev.games.index')->with('success', 'Game submitted for review.');
    }

    public function update(GameUpdateRequest $request, Game $game): RedirectResponse // SRS 3.1.2.5
    {
        abort_unless($game->developer_id === auth()->user()->developer->id, 403);
        $data = $request->validated();
        $normalizedDescription = str_replace(["\r\n", "\r"], "\n", $data['description']);
        $currentDescription = str_replace(["\r\n", "\r"], "\n", (string) $game->description);

        $removeIds = array_values(array_unique(array_map('intval', (array) ($data['remove_screenshots'] ?? []))));
        $screenshotsToRemove = $removeIds !== []
            ? $game->screenshots()->whereIn('id', $removeIds)->get()
            : collect();

        $metadataChanged = $game->name !== $data['name']
            || $currentDescription !== $normalizedDescription
            || $game->genre !== $data['genre']
            || $game->trailer_url !== (array_key_exists('trailer_url', $data) ? $data['trailer_url'] : $game->trailer_url)
            || $request->hasFile('cover')
            || $request->hasFile('file')
            || $request->hasFile('screenshots')
            || $screenshotsToRemove->isNotEmpty();

        $oldCover = null;
        $oldFile = null;

        DB::transaction(function () use ($request, $game, $data, $normalizedDescription, $metadataChanged, $screenshotsToRemove, &$oldCover, &$oldFile): void {
            $updates = Arr::only($data, ['name', 'genre']) + [
                'description' => $normalizedDescription,
                'price' => $data['price'],
                'trailer_url' => array_key_exists('trailer_url', $data) ? $data['trailer_url'] : $game->trailer_url,
            ];
            if ($request->hasFile('cover')) {
                $oldCover = $game->cover_path;
                $updates['cover_path'] = Media::store($request->file('cover'), 'covers');
            }
            if ($request->hasFile('file')) {
                $oldFile = $game->file_path;
                $updates['file_path'] = Media::store($request->file('file'), 'installers');
            }
            if ($metadataChanged && in_array($game->status, [GameStatus::Published, GameStatus::Rejected])) {
                $updates['status'] = GameStatus::PendingReview;
            }
            $game->update($updates);

            if ($screenshotsToRemove->isNotEmpty()) {
                $game->screenshots()->whereIn('id', $screenshotsToRemove->pluck('id'))->delete();
            }

            $nextSort = (int) ($game->screenshots()->max('sort') ?? -1) + 1;
            foreach ($request->file('screenshots', []) as $i => $shot) {
                $game->screenshots()->create([
                    'path' => Media::store($shot, 'screenshots'),
                    'sort' => $nextSort + $i,
                ]);
            }
        });

        if ($oldCover !== null && $oldCover !== $game->cover_path) {
            Media::delete($oldCover);
        }
        if ($oldFile !== null && $oldFile !== $game->file_path) {
            Media::delete($oldFile);
        }
        foreach ($screenshotsToRemove as $shot) {
            Media::delete($shot->path);
        }

        $message = $metadataChanged && $game->fresh()->status === GameStatus::PendingReview
            ? 'Changes submitted for re-review.' : 'Game updated.';

        return redirect()->route('dev.games.index')->with('success', $message);
    }

    public function archive(Game $game): RedirectResponse // SRS 3.1.2.6
    {
        abort_unless($game->developer_id === auth()->user()->developer->id, 403);
        abort_unless(in_array($game->status, [GameStatus::Published, GameStatus::Archived]), 403);
        $game->update(['status' => $game->status === GameStatus::Archived ? GameStatus::Published : GameStatus::Archived]);

        return back()->with('success', 'Availability updated.');
    }
}

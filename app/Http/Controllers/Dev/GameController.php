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
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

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
        $uploadedPaths = [];

        try {
            DB::transaction(function () use ($request, $data, &$uploadedPaths): void {
                $coverPath = Media::store($request->file('cover'), 'covers');
                $uploadedPaths[] = $coverPath;

                $filePath = Media::store($request->file('file'), 'installers');
                $uploadedPaths[] = $filePath;

                $game = auth()->user()->developer->games()->create([
                    ...Arr::only($data, ['name', 'description', 'genre']),
                    'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
                    'price' => $data['price'],
                    'trailer_url' => $data['trailer_url'] ?? null,
                    'cover_path' => $coverPath,
                    'file_path' => $filePath,
                    'status' => GameStatus::PendingReview,
                ]);
                foreach ($request->file('screenshots', []) as $i => $shot) {
                    $shotPath = Media::store($shot, 'screenshots');
                    $uploadedPaths[] = $shotPath;
                    $game->screenshots()->create(['path' => $shotPath, 'sort' => $i]);
                }
            });
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            foreach ($uploadedPaths as $uploadedPath) {
                Media::delete($uploadedPath);
            }
            Log::error('Game upload storage failed', [
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->withErrors(['file' => 'Gagal mengunggah berkas ke penyimpanan. Pastikan ukuran & format berkas valid lalu coba lagi.'])
                ->with('error', 'Unggahan berkas gagal diproses. Silakan coba lagi.');
        }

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
        $uploadedPaths = [];

        try {
            DB::transaction(function () use ($request, $game, $data, $normalizedDescription, $metadataChanged, $screenshotsToRemove, &$oldCover, &$oldFile, &$uploadedPaths): void {
                $updates = Arr::only($data, ['name', 'genre']) + [
                    'description' => $normalizedDescription,
                    'price' => $data['price'],
                    'trailer_url' => array_key_exists('trailer_url', $data) ? $data['trailer_url'] : $game->trailer_url,
                ];
                if ($request->hasFile('cover')) {
                    $oldCover = $game->cover_path;
                    $newCover = Media::store($request->file('cover'), 'covers');
                    $uploadedPaths[] = $newCover;
                    $updates['cover_path'] = $newCover;
                }
                if ($request->hasFile('file')) {
                    $oldFile = $game->file_path;
                    $newFile = Media::store($request->file('file'), 'installers');
                    $uploadedPaths[] = $newFile;
                    $updates['file_path'] = $newFile;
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
                    $newShot = Media::store($shot, 'screenshots');
                    $uploadedPaths[] = $newShot;
                    $game->screenshots()->create([
                        'path' => $newShot,
                        'sort' => $nextSort + $i,
                    ]);
                }
            });
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            foreach ($uploadedPaths as $uploadedPath) {
                Media::delete($uploadedPath);
            }
            Log::error('Game upload storage failed', [
                'game_id' => $game->id,
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->withErrors(['file' => 'Gagal mengunggah berkas ke penyimpanan. Pastikan ukuran & format berkas valid lalu coba lagi.'])
                ->with('error', 'Unggahan berkas gagal diproses. Silakan coba lagi.');
        }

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

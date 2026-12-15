<?php

namespace App\Http\Controllers;

use App\Enums\GameStatus;
use App\Enums\LibrarySource;
use App\Models\Download;
use App\Models\Game;
use App\Models\Library;
use App\Support\Media;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class DownloadController extends Controller
{
    public function show(Game $game): StreamedResponse|RedirectResponse
    {
        $user = auth()->user();

        $owned = Library::where('user_id', $user->id)->where('game_id', $game->id)->exists();

        // Owners keep access even if the game later leaves the published state.
        // Everyone else may only touch published games.
        abort_unless($owned || $game->status === GameStatus::Published, 404);

        if (! $owned && ! $game->isFree()) {
            return redirect()->route('store.show', $game->slug)
                ->with('error', 'Purchase this game to download it.');
        }

        if (! $owned) {
            try {
                Library::create([
                    'user_id' => $user->id,
                    'game_id' => $game->id,
                    'source' => LibrarySource::Free,
                ]);
            } catch (Throwable) {
                // Unique (user_id, game_id) violation — another request already claimed it.
            }
        }

        Download::create(['user_id' => $user->id, 'game_id' => $game->id]);

        try {
            return Media::download($game->file_path, $game->slug.'-installer.zip');
        } catch (NotFoundHttpException $e) {
            if ($game->file_path !== "installers/{$game->slug}.zip") {
                throw $e;
            }

            try {
                Media::put(
                    $game->file_path,
                    "GPlayNation installer placeholder untuk {$game->name} (slug: {$game->slug}).\n"
                        ."Ini bukan arsip biner sungguhan — file teks ini menggantikan .zip agar unduhan demo tetap berfungsi.\n"
                        ."Terima kasih telah mendukung game lokal Indonesia!\n",
                    'application/zip',
                );

                return Media::download($game->file_path, $game->slug.'-installer.zip');
            } catch (RequestException|ConnectionException|RuntimeException $storageError) {
                Log::error('Game installer download failed', [
                    'game_id' => $game->id,
                    'path' => $game->file_path,
                    'error' => $storageError->getMessage(),
                ]);

                return redirect()->route('store.show', $game->slug)
                    ->with('error', 'Berkas installer sementara tidak dapat diunduh. Silakan coba beberapa saat lagi.');
            }
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            Log::error('Game installer download failed', [
                'game_id' => $game->id,
                'path' => $game->file_path,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('store.show', $game->slug)
                ->with('error', 'Berkas installer sementara tidak dapat diunduh. Silakan coba beberapa saat lagi.');
        }
    }
}

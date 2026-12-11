<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GameStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerateRequest;
use App\Models\Game;
use App\Support\Csv;
use App\Support\Media;
use App\Support\Sql;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ModerationController extends Controller
{
    public function index(): View // SRS 3.1.4.1
    {
        [$query, $tab] = $this->filteredQuery(request('tab'), request('q'));

        return view('admin.moderation.index', [
            'games' => $query->paginate(20)->withQueryString(),
            'tab' => $tab,
            'stats' => [
                'menunggu' => Game::where('status', GameStatus::PendingReview)->count(),
                'disetujui' => Game::where('status', GameStatus::Published)->count(),
                'ditolak' => Game::where('status', GameStatus::Rejected)->count(),
            ],
        ]);
    }

    public function export(): StreamedResponse
    {
        [$query] = $this->filteredQuery(request('tab'), request('q'));
        $games = $query->get();

        $rows = $games->map(fn (Game $game) => [
            $game->name,
            $game->genre,
            $game->developer?->studio_name ?? '—',
            $game->price,
            $game->status->value,
            $game->created_at?->format('Y-m-d H:i:s') ?? '',
            $game->rejection_feedback ?? '',
        ])->all();

        return Csv::stream(
            'moderation-games.csv',
            ['Game', 'Genre', 'Developer', 'Price (IDR)', 'Status', 'Submitted At', 'Rejection Feedback'],
            $rows,
        );
    }

    /**
     * @return array{0: Builder<Game>, 1: string}
     */
    private function filteredQuery(mixed $rawTab, mixed $rawSearch): array
    {
        $tab = is_string($rawTab) ? $rawTab : 'semua';
        $tabStatuses = [
            'menunggu' => [GameStatus::PendingReview],
            'disetujui' => [GameStatus::Published],
            'ditolak' => [GameStatus::Rejected],
        ];
        $query = Game::with('developer')->latest();
        if (isset($tabStatuses[$tab])) {
            $query->whereIn('status', $tabStatuses[$tab]);
        } else {
            $tab = 'semua';
            $query->whereIn('status', [GameStatus::PendingReview, GameStatus::Published, GameStatus::Rejected]);
        }
        if (is_string($rawSearch) && trim($rawSearch) !== '') {
            $q = trim($rawSearch);
            $query->where(function (Builder $w) use ($q): void {
                Sql::whereContains($w, 'name', $q)
                    ->orWhereHas('developer', fn (Builder $d) => Sql::whereContains($d, 'studio_name', $q));
            });
        }

        return [$query, $tab];
    }

    public function show(Game $game): View
    {
        $game->load('developer', 'screenshots', 'iaps');
        $fileSize = Media::size($game->file_path);

        return view('admin.moderation.show', ['game' => $game, 'fileSize' => $fileSize]);
    }

    public function update(ModerateRequest $request, Game $game): RedirectResponse
    {
        $data = $request->validated();

        if ($data['action'] === 'approve') {
            $game->update(['status' => GameStatus::Published, 'rejection_feedback' => null]);

            return redirect()->route('admin.moderation.index')->with('success', 'Game published.');
        }

        $game->update(['status' => GameStatus::Rejected, 'rejection_feedback' => $data['feedback']]);

        return redirect()->route('admin.moderation.index')->with('success', 'Game rejected with feedback.');
    }
}

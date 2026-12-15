<?php

namespace App\Http\Controllers;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\IapOwnership;
use App\Models\Library;
use App\Models\Tag;
use App\Models\Wishlist;
use App\Support\Sql;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function index(Request $request): View
    {
        $rawQ = $request->query('q');
        $q = is_string($rawQ) ? Str::limit(trim($rawQ), 100, '') : '';
        $q = $q === '' ? null : $q;

        $rawGenre = $request->query('genre');
        $genre = is_string($rawGenre) && in_array($rawGenre, Game::GENRES, true) ? $rawGenre : null;

        $rawTag = $request->query('tag');
        $tag = is_string($rawTag) ? Str::limit(trim($rawTag), 50, '') : '';
        $tag = $tag === '' ? null : $tag;

        $rawPrice = $request->query('price');
        $price = is_string($rawPrice) && in_array($rawPrice, ['free', 'under50', '50to150', 'above150'], true)
            ? $rawPrice
            : null;

        $rawSort = $request->query('sort');
        $sort = is_string($rawSort) && in_array($rawSort, ['newest', 'price_asc', 'price_desc', 'name'], true)
            ? $rawSort
            : 'newest';

        $games = Game::published()
            ->with(['tags', 'promotions'])
            ->when($q, fn (Builder $query, string $q) => Sql::whereContains($query, 'name', $q))
            ->when($genre, fn (Builder $query, string $genre) => $query->where('genre', $genre))
            ->when($tag, fn (Builder $query, string $tag) => $query->whereHas('tags', fn (Builder $tags) => $tags->where('name', $tag)))
            ->when($price, fn (Builder $query, string $band) => $this->applyPriceBand($query, $band))
            ->when($sort === 'newest', fn (Builder $query) => $query->latest())
            ->when($sort === 'price_asc', fn (Builder $query) => $query->orderBy('price'))
            ->when($sort === 'price_desc', fn (Builder $query) => $query->orderByDesc('price'))
            ->when($sort === 'name', fn (Builder $query) => $query->orderBy('name'))
            ->paginate(12)
            ->withQueryString();

        return view('storefront.store', [
            'games' => $games,
            'genres' => Game::GENRES,
            'tags' => Tag::orderBy('name')->get(),
            'filters' => compact('q', 'genre', 'tag', 'price', 'sort'),
        ]);
    }

    public function show(Game $game): View
    {
        $viewer = auth()->user();

        $isOwner = $viewer !== null && (
            ($viewer->isDeveloper() && $game->developer?->user_id === $viewer->id)
            || $viewer->isAdmin()
        );

        abort_unless($game->status === GameStatus::Published || $isOwner, 404);

        $game->load(['screenshots', 'tags', 'developer']);
        $iaps = $game->iaps()->active()->get();

        $inLibrary = $viewer !== null
            && Library::where('user_id', $viewer->id)->where('game_id', $game->id)->exists();

        $wishlisted = $viewer !== null
            && Wishlist::where('user_id', $viewer->id)->where('game_id', $game->id)->exists();

        $ownedIapIds = $viewer !== null && $iaps->isNotEmpty()
            ? IapOwnership::where('user_id', $viewer->id)->whereIn('iap_id', $iaps->pluck('id'))->pluck('iap_id')->all()
            : [];

        return view('storefront.game', compact('game', 'iaps', 'inLibrary', 'wishlisted', 'ownedIapIds'));
    }

    private function applyPriceBand(Builder $query, string $band): void
    {
        match ($band) {
            'free' => $query->where('price', '=', 0),
            'under50' => $query->where('price', '>', 0)->where('price', '<', 50000),
            '50to150' => $query->where('price', '>=', 50000)->where('price', '<=', 150000),
            'above150' => $query->where('price', '>', 150000),
        };
    }
}

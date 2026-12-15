<?php

namespace App\Http\Controllers;

use App\Http\Requests\PostRequest;
use App\Models\Game;
use App\Models\Post;
use App\Support\Media;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CommunityController extends Controller
{
    public function index(): View
    {
        $rawTag = request('tag');
        $activeTag = is_string($rawTag) && trim($rawTag) !== '' ? mb_strtolower(trim($rawTag)) : null;
        $sort = request('sort') === 'top' ? 'top' : 'new';

        $query = Post::with('user', 'votes')
            ->when($activeTag !== null, fn ($q) => $q->whereJsonContains('hashtags', $activeTag));

        if ($sort === 'top') {
            $query->orderByRaw('(SELECT COALESCE(SUM(value), 0) FROM post_votes WHERE post_votes.post_id = posts.id) DESC');
        }

        $posts = $query->latest()
            ->paginate(20)
            ->withQueryString(); // score via Post::getScoreAttribute()

        $trending = Post::where('created_at', '>=', now()->subDays(7))
            ->get()                 // hydrate models so the hashtags 'array' cast applies
            ->pluck('hashtags')
            ->flatten()
            ->countBy()
            ->sortDesc()
            ->take(8);

        $topGames = Game::published()
            ->withCount(['downloads' => fn ($q) => $q->where('created_at', '>=', now()->startOfMonth())])
            ->orderByDesc('downloads_count')
            ->get()
            ->filter(fn ($game) => $game->downloads_count > 0)
            ->take(5)
            ->values();

        return view('community.index', compact('posts', 'trending', 'topGames', 'activeTag', 'sort'));
    }

    public function store(PostRequest $request): RedirectResponse
    {
        preg_match_all('/#([\p{L}\p{N}_]+)/u', $request->validated('body'), $m);
        $hashtags = array_values(array_unique(array_map(fn ($t) => mb_strtolower($t), $m[1])));

        $imagePath = null;
        if ($request->hasFile('image')) {
            try {
                $imagePath = Media::store($request->file('image'), 'posts');
            } catch (RequestException|ConnectionException|RuntimeException $e) {
                Log::error('Community post image upload failed', [
                    'user_id' => $request->user()->id,
                    'error' => $e->getMessage(),
                ]);

                return back()
                    ->withInput()
                    ->withErrors(['image' => 'Gagal mengunggah gambar. Silakan coba lagi.'])
                    ->with('error', 'Gagal mengunggah gambar postingan.');
            }
        }

        Post::create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
            'image_path' => $imagePath,
            'hashtags' => $hashtags,
        ]);

        return redirect()->route('community.index')->with('success', 'Posted!');
    }
}

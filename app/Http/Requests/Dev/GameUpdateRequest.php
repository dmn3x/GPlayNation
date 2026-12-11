<?php

namespace App\Http\Requests\Dev;

use App\Models\Game;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GameUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'genre' => ['required', Rule::in(Game::GENRES)],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'screenshots' => ['nullable', 'array', 'max:5'],
            'screenshots.*' => ['image', 'max:2048'],
            'remove_screenshots' => ['nullable', 'array'],
            'remove_screenshots.*' => ['integer'],
            'trailer_url' => ['nullable', 'url', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:zip,7z,rar,gz', 'max:51200'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $game = $this->route('game');
                if (! $game instanceof Game) {
                    return;
                }

                $removeIds = array_values(array_unique(array_map('intval', (array) $this->input('remove_screenshots', []))));
                $removingCount = $removeIds !== []
                    ? $game->screenshots()->whereIn('id', $removeIds)->count()
                    : 0;
                $remainingExisting = max(0, $game->screenshots()->count() - $removingCount);
                $newCount = count($this->file('screenshots', []));

                if ($remainingExisting + $newCount > 5) {
                    $validator->errors()->add(
                        'screenshots',
                        "A game may have at most 5 screenshots in total ({$remainingExisting} kept + {$newCount} new exceeds 5)."
                    );
                }
            },
        ];
    }
}

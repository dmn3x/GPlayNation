<?php

namespace App\Http\Requests\Dev;

use App\Models\Promotion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class PromotionRequest extends FormRequest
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
            'game_id' => ['bail', 'required', 'integer', 'min:1', 'max:9223372036854775807', 'exists:games,id'],
            'discount_percent' => ['required', 'integer', 'min:1', 'max:90'],
            'starts_at' => ['bail', 'required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'ends_at' => ['bail', 'required', 'date', 'after:starts_at', 'before_or_equal:2100-12-31', function ($attribute, $value, $fail) {
                $rawGameId = $this->input('game_id');
                if (! is_scalar($rawGameId) || preg_match('/^[0-9]{1,18}$/', (string) $rawGameId) !== 1) {
                    return;
                }
                try {
                    $startsAt = Carbon::parse($this->input('starts_at'));
                    $endsAt = Carbon::parse($value);
                } catch (\Throwable) {
                    return; // unparseable input is already flagged by the date rules
                }
                $overlap = Promotion::where('game_id', (int) $rawGameId)
                    ->where('ends_at', '>', $startsAt)
                    ->where('starts_at', '<', $endsAt)
                    ->exists();
                if ($overlap) {
                    $fail('This game already has a promotion in that period.');
                }
            }],
        ];
    }
}

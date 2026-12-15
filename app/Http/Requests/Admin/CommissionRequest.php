<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CommissionRequest extends FormRequest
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
            'percentage' => ['required', 'numeric', 'between:0,50'],
            'effective_from' => ['bail', 'required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
        ];
    }
}

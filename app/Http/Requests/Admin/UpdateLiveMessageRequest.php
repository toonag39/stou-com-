<?php

namespace App\Http\Requests\Admin;

use App\Enums\LiveMessageLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateLiveMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canOperateCommandCenter() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:500'],
            'level' => ['required', new Enum(LiveMessageLevel::class)],
        ];
    }
}

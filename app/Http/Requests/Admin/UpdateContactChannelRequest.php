<?php

namespace App\Http\Requests\Admin;

class UpdateContactChannelRequest extends StoreContactChannelRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['exam_session_id']);

        return $rules;
    }
}

<?php

namespace App\Http\Requests\Admin;

class UpdateImageAnnouncementRequest extends StoreImageAnnouncementRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['exam_session_id']);
        $rules['image'][0] = 'nullable';

        return $rules;
    }
}

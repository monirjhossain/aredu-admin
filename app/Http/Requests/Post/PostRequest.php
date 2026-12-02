<?php

namespace App\Http\Requests\Post;

// use Request;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class PostRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $rules = [
            'post_title' =>  'required',
            'post_content' => 'required',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            // 'file' => 'required',
            // 'categories' =>  'required',
            // 'tags' =>  'required',
        ];

        if ($this->isScholarship()) {
            $rules += [
                'meta.coverage' => 'required|string|max:120',
                'meta.city' => 'required|string|max:120',
                'meta.program_id' => 'nullable|string|max:60',
                'meta.degree' => 'required|string|max:120',
                'meta.teaching_language' => 'required|string|max:60',
                'meta.intake' => 'required|string|max:60',
                'meta.scholarship_type' => 'required|string|max:60',
                'meta.deadline' => 'required|date',
                'meta.universities' => 'nullable|integer|min:0|max:10000',
            ];
        }

        return $rules;
    }

    /**
     * Extra checks that need the database (deadline must be today or later
     * when creating or when the deadline is changed; old expired records can
     * still be edited without touching the deadline).
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (!$this->isScholarship() || !$this->deadlineNeedsFutureCheck()) {
                return;
            }

            $deadline = $this->input('meta.deadline');
            if ($deadline && strtotime($deadline) !== false && strtotime($deadline) < strtotime(date('Y-m-d'))) {
                $validator->errors()->add('meta.deadline', 'The Deadline must be today or a future date.');
            }
        });
    }

    private function isScholarship()
    {
        return $this->input('post_type') === 'scholarship';
    }

    /**
     * True when creating a scholarship, or when the deadline differs from the stored value.
     */
    private function deadlineNeedsFutureCheck()
    {
        $route = $this->route();
        $id = $route ? collect($route->parameters())->first() : null;

        if (!$id) {
            return true;
        }

        $post = \App\Models\Post\Post::find($id);
        if (!$post) {
            return true;
        }

        return (string) $post->getMeta('deadline', '') !== (string) $this->input('meta.deadline');
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            'address' => 'Address',
            'city' =>  'City',
            'condominium_name' =>  'Condominium Name',
            'country' =>  'Country',
            'fiscal_code' =>  'Fiscal Code',
            'iban' =>  'IBAN',
            'pec' =>  'PEC',
            'sdi' =>  'SDI',
            'zip_code' =>  'Zip Code',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array
     */
    public function messages()
    {
        return [
            // 'video_url.different' => __('the_main_video_and_demo_video_must_be_different'),
            // 'video_url.regex' => __('support_only_vimeo_url'),
            // 'lesson.demo.regex' => __('support_only_vimeo_url'),
            'image.mimes' => 'The Featured Image must be a JPG, PNG or WEBP file.',
            'image.max' => 'The Featured Image may not be larger than 2 MB.',
            'meta.coverage.required' => 'Please select a Coverage.',
            'meta.city.required' => 'Please select a City, Province.',
            'meta.degree.required' => 'Please select a Degree.',
            'meta.teaching_language.required' => 'Please select a Teaching language.',
            'meta.intake.required' => 'Please select an Intake.',
            'meta.scholarship_type.required' => 'Please select a Scholarship type.',
            'meta.deadline.required' => 'Please enter a Deadline.',
            'meta.deadline.date' => 'The Deadline must be a valid date.',
            'meta.universities.integer' => 'Universities count must be a whole number.',
            'meta.universities.min' => 'Universities count cannot be negative.',
        ];
    }
}

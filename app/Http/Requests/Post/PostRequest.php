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
            // Scholarships linked from the university form (ids are re-checked against real scholarship posts)
            'university_scholarships' => 'nullable|array',
            'university_scholarships.*' => 'integer',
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
                'meta.eligibility' => 'nullable|string|max:5000',
                'meta.documents_required' => 'nullable|string|max:5000',
                'meta.regular_rmb' => 'nullable|numeric|min:0|max:99999999',
                'meta.discount_rmb' => 'nullable|numeric|min:0|max:99999999',
                'meta.scholarship_levels' => ['nullable', 'regex:/^[ABCD](,[ABCD])*$/'],
                'meta.scholarship_info' => 'nullable|string|max:5000',
            ];
        }

        return $rules;
    }

    /**
     * The scholarship levels arrive as checkboxes (meta[scholarship_levels][]);
     * store them as one "A,B" string like every other meta value.
     */
    protected function prepareForValidation()
    {
        if (!$this->isScholarship() || !is_array($this->input('meta'))) {
            return;
        }

        $meta = $this->input('meta');

        if (array_key_exists('scholarship_levels', $meta) && is_array($meta['scholarship_levels'])) {
            $levels = array_values(array_intersect(['A', 'B', 'C', 'D'], array_map('strval', $meta['scholarship_levels'])));
            // No box ticked: null, so an update clears the stored levels
            $meta['scholarship_levels'] = $levels ? implode(',', $levels) : null;
            $this->merge(['meta' => $meta]);
        }
    }

    /**
     * Extra checks that need the database (deadline must be today or later
     * when creating or when the deadline is changed; old expired records can
     * still be edited without touching the deadline).
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->isScholarship()) {
                $regular = $this->input('meta.regular_rmb');
                $discount = $this->input('meta.discount_rmb');
                if (is_numeric($regular) && is_numeric($discount) && (float) $discount > (float) $regular) {
                    $validator->errors()->add('meta.discount_rmb', 'The Discount RMB cannot be higher than the Regular RMB.');
                }
            }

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
            'meta.regular_rmb' => 'Regular RMB',
            'meta.discount_rmb' => 'Discount RMB',
            'meta.scholarship_levels' => 'Scholarship levels',
            'meta.scholarship_info' => 'Scholarship info',
            'meta.eligibility' => 'Eligibility',
            'meta.documents_required' => 'Required documents',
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
        ];
    }
}

<?php

namespace App\Http\Requests\Inquiry;

use Illuminate\Foundation\Http\FormRequest;

class WebsiteInquiryRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'required|email|max:255',
            'mobile_no' => 'required|string|max:50',
            'country' => 'nullable|string|max:255',
            'country_preferred' => 'nullable|string|max:255',
            'course' => 'nullable|string|max:255',
            'last_education' => 'nullable|string|max:255',
            'message' => 'nullable|string|max:5000',
            'oppurtunity' => 'nullable|string|max:50',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'type' => 'nullable|string|max:255',
            'scholarship_id' => 'nullable|integer|exists:posts,id',
            'university_id' => 'nullable|integer|exists:posts,id',
            'gender' => 'nullable|string|in:Male,Female,Other',
            'birth_date' => 'nullable|date|before:today',
            'passport_no' => 'nullable|string|max:60',
            'result' => 'nullable|string|max:20',
            'year' => 'nullable|string|max:20',
            'additional_note' => 'nullable|string|max:2000',
        ];
    }

    /**
     * A scholarship application must target an open scholarship:
     * post_type = scholarship, visible (status null or 1), deadline not passed.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (!$this->filled('scholarship_id')) {
                return;
            }

            $scholarship = \App\Models\Post\Post::find($this->input('scholarship_id'));

            if (!$scholarship || $scholarship->post_type !== 'scholarship') {
                $validator->errors()->add('scholarship_id', 'The selected scholarship is not valid.');
                return;
            }

            $visible = $scholarship->status === null || (int) $scholarship->status === 1;
            $deadline = trim((string) $scholarship->getMeta('deadline', ''));
            $expired = $deadline !== '' && $deadline < now()->toDateString();

            if (!$visible || $expired) {
                $validator->errors()->add('scholarship_id', 'This scholarship is closed for applications.');
                return;
            }

            // When the admin linked universities to this scholarship, the applicant must pick one of them
            $linkedIds = \Illuminate\Support\Facades\Schema::hasTable('scholarship_university')
                ? $scholarship->linkedUniversities()->where('post_type', 'university')->pluck('posts.id')->map(fn ($id) => (int) $id)->all()
                : [];

            if (count($linkedIds) > 0) {
                $universityId = (int) $this->input('university_id');
                if ($universityId === 0) {
                    $validator->errors()->add('university_id', 'Please select a university.');
                    return;
                }
                if (!in_array($universityId, $linkedIds, true)) {
                    $validator->errors()->add('university_id', 'The selected university is not available for this scholarship.');
                    return;
                }
            }

            // One application per email per scholarship (column exists only after the migration ran)
            if ($this->filled('email') && \Illuminate\Support\Facades\Schema::hasColumn('inquiries', 'scholarship_id')) {
                $alreadyApplied = \App\Models\Inquiry\Inquiry::where('scholarship_id', $scholarship->id)
                    ->where('email', trim((string) $this->input('email')))
                    ->exists();

                if ($alreadyApplied) {
                    $validator->errors()->add('email', 'You have already applied for this scholarship with this email. Our team will contact you soon.');
                }
            }
        });
    }

    public function attributes()
    {
        return [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'mobile_no' => 'phone number',
            'country_preferred' => 'preferred country',
            'last_education' => 'last education',
        ];
    }
}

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

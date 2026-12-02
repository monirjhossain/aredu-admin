<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\BaseController;
use App\Http\Requests\Inquiry\WebsiteInquiryRequest;
use App\Models\Inquiry\Inquiry;
use App\Services\InquiryFormDataService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InquiryController extends BaseController
{
    public function educationLevels(InquiryFormDataService $formData)
    {
        return $this->sendResponse([
            'levels' => $formData->lastEducationLevels()->values(),
        ], 'successfully.');
    }

    /**
     * Website apply / contact form submit.
     */
    public function store(WebsiteInquiryRequest $request)
    {
        DB::beginTransaction();

        try {
            $payload = [
                'type' => $request->input('type', 'From Web - Inquiry'),
                'first_name' => $request->input('first_name'),
                'last_name' => $request->input('last_name'),
                'email' => $request->input('email'),
                'mobile_no' => $request->input('mobile_no'),
                'country' => $request->input('country'),
                'country_preferred' => $request->input('country_preferred'),
                'course' => $request->input('course'),
                'last_education' => $request->input('last_education'),
                'message' => $request->input('message'),
                'oppurtunity' => $request->input('oppurtunity'),
                'status' => 1,
                'view' => 0,
            ];

            if ($request->filled('branch_id') && Schema::hasColumn('inquiries', 'branch_id')) {
                $payload['branch_id'] = (int) $request->input('branch_id');
            }

            if ($request->filled('scholarship_id') && Schema::hasColumn('inquiries', 'scholarship_id')) {
                $payload['scholarship_id'] = (int) $request->input('scholarship_id');

                // Validated against the scholarship's linked universities in WebsiteInquiryRequest
                if ($request->filled('university_id')) {
                    $payload['university'] = \App\Models\Post\Post::where('id', (int) $request->input('university_id'))
                        ->where('post_type', 'university')
                        ->value('post_title');
                }
            }

            // Scholarship applicant details: stored as columns so admin can list, filter and export them.
            // Guarded so the API keeps working until the migration has run.
            $applicantFields = ['result', 'year', 'gender', 'birth_date', 'passport_no', 'additional_note'];
            foreach ($applicantFields as $field) {
                if ($request->filled($field) && Schema::hasColumn('inquiries', $field)) {
                    $payload[$field] = $request->input($field);
                }
            }

            $payload = array_filter($payload, function ($value) {
                return $value !== null && $value !== '';
            });

            // Keep status/view even if 0/1 filtered incorrectly
            $payload['status'] = 1;
            $payload['view'] = 0;

            $inquiry = Inquiry::create($payload);

            DB::commit();

            return $this->sendResponse(
                [
                    'inquiry' => [
                        'id' => $inquiry->id,
                        'tracking_id' => $inquiry->tracking_id ?? null,
                        'full_name' => $inquiry->full_name,
                    ],
                ],
                'Successfully Submitted'
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return $this->sendError(
                'Sorry, Operation Failed',
                ['error' => config('app.debug') ? $th->getMessage() : 'Operation failed'],
                500
            );
        }
    }
}

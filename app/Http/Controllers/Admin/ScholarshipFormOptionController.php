<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScholarshipFormOption;
use App\Support\PublicContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class ScholarshipFormOptionController extends Controller
{
    private $groups = [
        'coverage' => 'Coverage',
        'degree' => 'Degree',
        'language' => 'Teaching language',
        'intake' => 'Intake',
        'scholarship_type' => 'Scholarship type',
    ];

    public function index()
    {
        $options = ScholarshipFormOption::query()->orderBy('sort')->orderBy('label')->get()->groupBy('group');
        $usage = ScholarshipFormOption::usageMap();

        return view('admin.post.scholarship_options', [
            'groups' => $this->groups,
            'options' => $options,
            'usage' => $usage,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'group' => 'required|in:' . implode(',', array_keys($this->groups)),
            'label' => 'required|string|max:120',
        ]);

        ScholarshipFormOption::firstOrCreate(
            ['group' => $data['group'], 'label' => trim($data['label'])],
            ['sort' => ScholarshipFormOption::where('group', $data['group'])->count() + 1]
        );

        PublicContent::forgetCaches();
        Session::flash('success', 'Option added.');

        return redirect()->route('scholarship-options.index');
    }

    public function update(Request $request, ScholarshipFormOption $scholarship_option)
    {
        $data = $request->validate([
            'label' => [
                'required',
                'string',
                'max:120',
                Rule::unique('scholarship_form_options', 'label')
                    ->where('group', $scholarship_option->group)
                    ->ignore($scholarship_option->id),
            ],
            'sort' => 'required|integer|min:0|max:65535',
        ]);

        $oldLabel = $scholarship_option->label;
        $newLabel = trim($data['label']);

        DB::transaction(function () use ($scholarship_option, $oldLabel, $newLabel, $data) {
            // Keep existing scholarships pointing at the renamed value
            ScholarshipFormOption::renameInUse($scholarship_option->group, $oldLabel, $newLabel);

            $scholarship_option->update([
                'label' => $newLabel,
                'sort' => (int) $data['sort'],
            ]);
        });

        PublicContent::forgetCaches();
        Session::flash('success', 'Option updated.');

        return redirect()->route('scholarship-options.index');
    }

    public function destroy(ScholarshipFormOption $scholarship_option)
    {
        $inUse = $scholarship_option->usageCount();
        if ($inUse > 0) {
            Session::flash('error', "\"{$scholarship_option->label}\" is used by {$inUse} scholarship(s). Change those first, then remove it.");

            return redirect()->route('scholarship-options.index');
        }

        $scholarship_option->delete();
        PublicContent::forgetCaches();
        Session::flash('success', 'Option removed.');

        return redirect()->route('scholarship-options.index');
    }
}

@php
    $scholarshipPost = $post ?? null;
    $scholarshipMeta = function ($key, $default = '') use ($scholarshipPost) {
        $old = old('meta.' . $key);
        if ($old !== null) {
            return $old;
        }
        return $scholarshipPost ? $scholarshipPost->getMeta($key, $default) : $default;
    };

    $cityOptions = collect($categories ?? [])->filter(function ($category) {
        return \App\Support\ChinaRegionMap::isLocationCategory($category->slug, $category->name);
    })->pluck('name')->unique()->sort()->values();

    $degreeOptions = \App\Models\ScholarshipFormOption::labels('degree');
    $languageOptions = \App\Models\ScholarshipFormOption::labels('language');
    $typeOptions = \App\Models\ScholarshipFormOption::labels('scholarship_type');
    $intakeOptions = \App\Models\ScholarshipFormOption::labels('intake');
    $coverageOptions = \App\Models\ScholarshipFormOption::labels('coverage');

    $select = function ($name, $options, $current) {
        $options = collect($options);
        if ($current && !$options->contains($current)) {
            $options->prepend($current);
        }
        return $options;
    };
@endphp

<div class="form-group">
    <label>Coverage</label>
    <select name="meta[coverage]" class="form-control">
        <option value="">Select coverage</option>
        @foreach($select('coverage', $coverageOptions, $scholarshipMeta('coverage')) as $option)
            <option value="{{ $option }}" @if($scholarshipMeta('coverage') == $option) selected @endif>{{ $option }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    <label>City, Province</label>
    <select name="meta[city]" class="form-control">
        <option value="">Select city</option>
        @foreach($select('city', $cityOptions, $scholarshipMeta('city')) as $option)
            <option value="{{ $option }}" @if($scholarshipMeta('city') == $option) selected @endif>{{ $option }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    <label>Program ID</label>
    <input type="text" name="meta[program_id]" value="{{ $scholarshipMeta('program_id') }}" class="form-control" placeholder="CME2603300047">
</div>
<div class="form-group">
    <label>Degree</label>
    <select name="meta[degree]" class="form-control">
        <option value="">Select degree</option>
        @foreach($select('degree', $degreeOptions, $scholarshipMeta('degree')) as $option)
            <option value="{{ $option }}" @if($scholarshipMeta('degree') == $option) selected @endif>{{ $option }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    <label>Teaching language</label>
    <select name="meta[teaching_language]" class="form-control">
        <option value="">Select language</option>
        @foreach($select('language', $languageOptions, $scholarshipMeta('teaching_language')) as $option)
            <option value="{{ $option }}" @if($scholarshipMeta('teaching_language') == $option) selected @endif>{{ $option }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    <label>Intake</label>
    <select name="meta[intake]" class="form-control">
        <option value="">Select intake</option>
        @foreach($select('intake', $intakeOptions, $scholarshipMeta('intake')) as $option)
            <option value="{{ $option }}" @if($scholarshipMeta('intake') == $option) selected @endif>{{ $option }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    <label>Scholarship type</label>
    <select name="meta[scholarship_type]" class="form-control">
        <option value="">Select type</option>
        @foreach($select('type', $typeOptions, $scholarshipMeta('scholarship_type')) as $option)
            <option value="{{ $option }}" @if($scholarshipMeta('scholarship_type') == $option) selected @endif>{{ $option }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    <label>Deadline</label>
    <input type="date" name="meta[deadline]" value="{{ $scholarshipMeta('deadline') }}" class="form-control">
</div>
<div class="form-group">
    <label>Eligibility <small class="text-muted">(optional, one item per line)</small></label>
    <textarea name="meta[eligibility]" rows="5" class="form-control" placeholder="Bachelor degree or above&#10;Minimum GPA 3.0&#10;Age under 35">{{ $scholarshipMeta('eligibility') }}</textarea>
</div>
<div class="form-group">
    <label>Required documents <small class="text-muted">(optional, one item per line)</small></label>
    <textarea name="meta[documents_required]" rows="5" class="form-control" placeholder="Passport copy&#10;Academic transcripts&#10;Recommendation letter">{{ $scholarshipMeta('documents_required') }}</textarea>
</div>

@php
    $levelsRaw = $scholarshipMeta('scholarship_levels');
    $selectedLevels = is_array($levelsRaw) ? $levelsRaw : array_map('trim', explode(',', (string) $levelsRaw));
@endphp
<div class="form-row">
    <div class="form-group col-md-6">
        <label>Regular fee (RMB) <small class="text-muted">(optional)</small></label>
        <input type="number" name="meta[regular_rmb]" value="{{ $scholarshipMeta('regular_rmb') }}" class="form-control" min="0" step="0.01" placeholder="e.g. 24000">
    </div>
    <div class="form-group col-md-6">
        <label>Discount fee (RMB) <small class="text-muted">(optional, not above regular)</small></label>
        <input type="number" name="meta[discount_rmb]" value="{{ $scholarshipMeta('discount_rmb') }}" class="form-control" min="0" step="0.01" placeholder="e.g. 12000">
    </div>
</div>
<div class="form-group">
    <label>Scholarship levels <small class="text-muted">(optional)</small></label>
    {{-- Empty value keeps the field in the request so unticking every box clears it --}}
    <input type="hidden" name="meta[scholarship_levels][]" value="">
    <div>
        @foreach (['A', 'B', 'C', 'D'] as $level)
            <label class="mr-5 mb-0 font-weight-bold">
                <input type="checkbox" name="meta[scholarship_levels][]" value="{{ $level }}" @if(in_array($level, $selectedLevels, true)) checked @endif>
                Type {{ $level }}
            </label>
        @endforeach
    </div>
</div>
<div class="form-group">
    <label>Scholarship info <small class="text-muted">(optional: what is covered, conditions, stipend, notes)</small></label>
    <textarea name="meta[scholarship_info]" rows="5" class="form-control">{{ $scholarshipMeta('scholarship_info') }}</textarea>
</div>

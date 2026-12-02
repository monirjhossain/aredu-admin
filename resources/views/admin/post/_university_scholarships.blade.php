{{-- University form: link scholarships from this side (same link as "Linked universities" on the scholarship form) --}}
@if (($type ?? '') === 'university' && isset($linkableScholarships))
<div class="form-group">
    <label>Linked scholarships</label>
    <input type="hidden" name="university_scholarships_submitted" value="1">
    <div class="border p-3" style="max-height: 220px; overflow-y: auto;">
        @forelse($linkableScholarships as $sch)
        <div class="custom-control custom-checkbox mb-2">
            <input class="custom-control-input" type="checkbox" name="university_scholarships[]" id="university-sch-{{ $sch->id }}" value="{{ $sch->id }}" @if(in_array($sch->id, old('university_scholarships', $selectedScholarshipIds ?? []))) checked @endif>
            <label class="custom-control-label" for="university-sch-{{ $sch->id }}">
                {{ $sch->post_title }}
                @if ($sch->status !== null && (int) $sch->status !== 1)
                    <span class="badge badge-light-warning ml-1">Draft</span>
                @endif
            </label>
        </div>
        @empty
        <span class="text-muted">No scholarships yet. Add them under Scholarships first.</span>
        @endforelse
    </div>
    <small class="form-text text-muted">The website marks this university as "Scholarship available" only when an active scholarship is linked here. Draft scholarships do not count.</small>
</div>
@endif

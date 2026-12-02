{{-- University form: logo (shown next to the name on the website) and extra photos. The cover photo is the "Cover Image" field below. --}}
@if (($type ?? '') === 'university')
@php
    $currentLogo = isset($post) ? $post->logo_url : null;
    $currentGallery = isset($post) && $post->relationLoaded('images') ? $post->images : collect();
@endphp
<div class="form-group">
    <label class="control-label">University Logo</label>
    <small class="text-muted d-block mb-2">Shown next to the university name on the website. JPG, PNG or WEBP, max 2 MB. A square logo on a plain background looks best.</small>
    <div class="d-flex align-items-center">
        <div class="mr-4 border rounded bg-white d-flex align-items-center justify-content-center" style="width: 90px; height: 90px; overflow: hidden;">
            <img id="universityLogoPreview" src="{{ $currentLogo ?: '' }}" alt="" style="max-width: 100%; max-height: 100%; object-fit: contain; {{ $currentLogo ? '' : 'display: none;' }}">
            <span id="universityLogoEmpty" class="text-muted small" style="{{ $currentLogo ? 'display: none;' : '' }}">No logo</span>
        </div>
        <div>
            <input class="form-control @error('logo') is-invalid @enderror" type="file" name="logo" accept="image/png,image/jpeg,image/webp" onchange="previewUniversityLogo(event)">
            @error('logo')
                <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
            @if ($currentLogo)
                <div class="custom-control custom-checkbox mt-2">
                    <input class="custom-control-input" type="checkbox" name="remove_logo" id="remove_logo" value="1">
                    <label class="custom-control-label" for="remove_logo">Remove current logo</label>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="form-group">
    <label class="control-label">University Images</label>
    <small class="text-muted d-block mb-2">Extra photos of the university (campus, buildings, classrooms). Up to 10 per upload, 30 in total, JPG, PNG or WEBP, max 2 MB each. They show in the photo gallery on the university page.</small>
    @if ($currentGallery->count())
        <div class="row mb-3">
            @foreach ($currentGallery as $img)
                <div class="col-6 col-md-3 mb-3">
                    <div class="border rounded p-1 h-100">
                        <a href="{{ $img->url }}" target="_blank">
                            <img src="{{ $img->url }}" alt="" class="img-fluid rounded" style="width: 100%; height: 90px; object-fit: cover;">
                        </a>
                        <div class="custom-control custom-checkbox mt-1">
                            <input class="custom-control-input" type="checkbox" name="remove_gallery_images[]" id="remove_gallery_{{ $img->id }}" value="{{ $img->id }}">
                            <label class="custom-control-label small" for="remove_gallery_{{ $img->id }}">Remove</label>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    <input class="form-control @error('gallery_images') is-invalid @enderror @error('gallery_images.*') is-invalid @enderror" type="file" name="gallery_images[]" accept="image/png,image/jpeg,image/webp" multiple onchange="previewUniversityImages(event)">
    @error('gallery_images')
        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
    @enderror
    @foreach ($errors->get('gallery_images.*') as $messages)
        @foreach ($messages as $message)
            <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @endforeach
    @endforeach
    <div id="universityImagesPreview" class="row mt-3"></div>
</div>
@push('scripts')
<script>
    function previewUniversityLogo(event) {
        var file = event.target.files[0];
        var img = document.getElementById('universityLogoPreview');
        var empty = document.getElementById('universityLogoEmpty');
        if (!file) { return; }
        img.src = URL.createObjectURL(file);
        img.style.display = '';
        empty.style.display = 'none';
    }
    function previewUniversityImages(event) {
        var box = document.getElementById('universityImagesPreview');
        box.innerHTML = '';
        Array.prototype.forEach.call(event.target.files, function (file) {
            var col = document.createElement('div');
            col.className = 'col-6 col-md-3 mb-3';
            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.className = 'img-fluid rounded border';
            img.style.cssText = 'width: 100%; height: 90px; object-fit: cover;';
            col.appendChild(img);
            box.appendChild(col);
        });
    }
</script>
@endpush
@endif

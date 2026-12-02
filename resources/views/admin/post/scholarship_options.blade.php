@extends('layouts.default')

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-6">
                <h1 class="m-0 text-dark">Scholarship options</h1>
                <div class="text-muted mt-1">Dropdown lists used on the scholarship form and the website filters.</div>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('scholarships.index') }}">Scholarships</a></li>
                    <li class="breadcrumb-item active">Options</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        @include('includes.errors')

        <div class="alert alert-light border mb-5">
            City still comes from <a href="{{ route('category.index') }}">Cities / Categories</a>. The lists below are everything else.
            Sort order controls the order on the scholarship form. Renaming an option also updates every scholarship that uses it.
        </div>

        <div class="row">
            @foreach($groups as $key => $title)
                @php $items = $options[$key] ?? collect(); @endphp
                <div class="col-md-6 col-xl-4 mb-5">
                    <div class="card card-custom h-100">
                        <div class="card-header">
                            <div class="card-title">
                                <h3 class="card-label mb-0">{{ $title }}</h3>
                            </div>
                            <div class="card-toolbar">
                                <span class="label label-inline label-light-primary font-weight-bold">{{ $items->count() }}</span>
                            </div>
                        </div>
                        <div class="card-body">
                            @forelse($items as $option)
                                @php $inUse = $usage[$option->usageKey()] ?? 0; @endphp
                                <div class="border-bottom pb-3 mb-3">
                                    {{-- Save form --}}
                                    <form method="POST" action="{{ route('scholarship-options.update', $option) }}" class="d-flex align-items-center mb-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="label" value="{{ $option->label }}"
                                            class="form-control form-control-sm mr-2" maxlength="120" required aria-label="Label">
                                        <input type="number" name="sort" value="{{ $option->sort }}" min="0" max="65535"
                                            class="form-control form-control-sm mr-2" style="width: 80px;" title="Sort order" aria-label="Sort order" required>
                                        <button type="submit" class="btn btn-sm btn-primary font-weight-bold">Save</button>
                                    </form>

                                    {{-- Delete form is a sibling, not nested --}}
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="text-muted font-size-sm">
                                            {{ $inUse > 0 ? 'Used in ' . $inUse . ' scholarship(s)' : 'Not used' }}
                                        </span>
                                        <form method="POST" action="{{ route('scholarship-options.destroy', $option) }}"
                                            onsubmit="return confirm({{ json_encode('Remove ' . $option->label . '?') }});">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light-danger font-weight-bold"
                                                @if($inUse > 0) disabled title="Change the scholarships using this option first" @endif>
                                                <i class="ki ki-close icon-xs"></i> Remove
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted mb-4">No options yet.</p>
                            @endforelse

                            <form method="POST" action="{{ route('scholarship-options.store') }}" class="d-flex mt-4">
                                @csrf
                                <input type="hidden" name="group" value="{{ $key }}">
                                <input type="text" name="label" class="form-control mr-2" placeholder="Add {{ strtolower($title) }}" required maxlength="120">
                                <button class="btn btn-primary font-weight-bold px-6">Add</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

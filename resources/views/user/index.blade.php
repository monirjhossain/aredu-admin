@extends('layouts.default')
@section('content')
    <div class="card card-custom">
        <div class="card-header flex-wrap py-5">
            <div class="card-title">
                <h2> User Management</h2>
            </div>
            <div class="card-toolbar">
                <a href="{{ route('user-management.create') }}" class="btn btn-sm btn-primary font-weight-bolder">
                    <i class="la la-plus"></i>Add New User
                </a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('user-management.index') }}" class="mb-6">
                <div class="row">
                    <div class="col-lg-3 col-md-6 mb-3">
                        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm"
                            placeholder="Search name, email, phone">
                    </div>
                    <div class="col-lg-2 col-md-6 mb-3">
                        <select name="role_id" class="form-control form-control-sm">
                            <option value="">All roles</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" {{ ($filters['role_id'] ?? '') == $role->id ? 'selected' : '' }}>
                                    {{ $role->user_type }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($branches->count() > 1)
                        <div class="col-lg-2 col-md-6 mb-3">
                            <select name="branch" class="form-control form-control-sm">
                                <option value="">All branches</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ ($filters['branch'] ?? '') == $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if ($hasStatus)
                        <div class="col-lg-2 col-md-6 mb-3">
                            <select name="status" class="form-control form-control-sm">
                                <option value="">Any status</option>
                                <option value="1" {{ ($filters['status'] ?? '') === '1' ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ ($filters['status'] ?? '') === '0' ? 'selected' : '' }}>Disabled</option>
                            </select>
                        </div>
                    @endif
                    <div class="col-lg-3 col-md-6 mb-3">
                        <button type="submit" class="btn btn-sm btn-primary mr-2">Filter</button>
                        <a href="{{ route('user-management.index') }}" class="btn btn-sm btn-light">Reset</a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover mb-6 font-size-h6">
                    <thead class="thead-light ">
                        <tr>
                            <th scope="col" width="30">#</th>
                            <th scope="col">Name</th>
                            <th scope="col">Role Name</th>
                            <th scope="col">Branch</th>
                            <th scope="col">Email</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $row)
                            <tr>
                                <th scope="row" class="tg-bn">
                                    @if ($row->profile_pic != null)
                                        <div class="symbol symbol-35px symbol-circle" style="width:50px;">
                                            <img alt="Pic" src="{{ asset('/uploads/profile/' . $row->profile_pic) }}"
                                                width="200">
                                        </div>
                                    @else
                                        <div class="symbol symbol-35px symbol-circle text-capitalize">
                                            <span
                                                class="symbol-label bg-danger text-light fw-bold h3">{{ mb_substr((string) $row->name, 0, 1) }}</span>
                                        </div>
                                    @endif
                                </th>
                                <td>{{ $row->name }}<br><small class="text-muted">{{ $row->username }}</small></td>
                                <td>{{ $row->role ? $row->role->user_type : 'No role' }}</td>
                                <td>{{ $row->branchInfo->name ?? '-' }}</td>
                                <td>{{ $row->email }}</td>
                                <td>{{ $row->mobile_no }}</td>
                                <td>
                                    @if ($row->isActive())
                                        <span class="label label-inline label-light-success font-weight-bold">Active</span>
                                    @else
                                        <span class="label label-inline label-light-danger font-weight-bold">Disabled</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <a href="{{ route('students.index') }}?counselor={{ $row->id }}&perpage=500"
                                        class="btn btn-primary btn-shadow btn-sm font-weight-bold pt-1 pb-1 mb-1">Students</a>
                                    <a href="{{ route('user-management.show', $row->id) }}"
                                        class="btn btn-primary btn-shadow btn-sm font-weight-bold pt-1 pb-1 mb-1">Details</a>
                                    <a href="{{ route('user-management.edit', $row->id) }}"
                                        class="btn btn-success btn-shadow btn-sm font-weight-bold pt-1 pb-1 mb-1">Edit</a>
                                    @if ($hasStatus)
                                        <form action="{{ route('user-management.status', $row->id) }}" method="POST"
                                            class="d-inline js-confirm-form"
                                            data-text="{{ $row->isActive() ? 'Disable this user? They will not be able to log in.' : 'Enable this user?' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="button"
                                                class="btn btn-warning btn-shadow btn-sm font-weight-bold pt-1 pb-1 mb-1 js-confirm-submit">{{ $row->isActive() ? 'Disable' : 'Enable' }}</button>
                                        </form>
                                    @endif
                                    <form action="{{ route('user-management.destroy', $row->id) }}" method="POST"
                                        class="d-inline js-confirm-form"
                                        data-text="Delete this user permanently? If the user has linked records, disable the account instead.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                            class="btn btn-danger btn-shadow btn-sm font-weight-bold pt-1 pb-1 mb-1 js-confirm-submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-8">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {!! $users->links() !!}
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.querySelectorAll('.js-confirm-submit').forEach(function (button) {
            button.addEventListener('click', function () {
                var form = button.closest('form');
                Swal.fire({
                    title: "Warning!",
                    text: form.dataset.text || "Are you sure?",
                    icon: "warning",
                    buttonsStyling: false,
                    confirmButtonText: "<i class='la la-check'></i> Yes",
                    showCancelButton: true,
                    cancelButtonText: "<i class='la la-close'></i> No",
                    customClass: {
                        confirmButton: "btn btn-danger",
                        cancelButton: "btn btn-success"
                    }
                }).then(function (result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endsection

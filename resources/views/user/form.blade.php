@php
    $editing = !empty($user);
@endphp
<div class="card-body card-block">
    <div class="row">
        <div class="col-lg-4 col-md-4 col-sm-12">
            <div class="form-group">
                <label for="role_id" class=" form-control-label">User Type <span class="text-danger">*</span></label>
                <select name="role_id" id="role_id" class="form-control">
                    <option value="">None</option>
                    @foreach ($roles as $item)
                        <option value="{{ $item->id }}" {{ old('role_id', $user->role_id ?? '') == $item->id ? 'selected' : '' }}>
                            {{ $item->user_type }}
                        </option>
                    @endforeach
                </select>
                <span style="color: red"> {{ $errors->first('role_id') }} </span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-sm-12">
            <div class="form-group">
                <label for="name" class=" form-control-label">Full Name <span class="text-danger">*</span></label>
                <input value="{{ old('name', $user->name ?? '') }}" type="text" id="name" name="name"
                    placeholder="Full Name" class="form-control form-control-sm">
                <span style="color: red"> {{ $errors->first('name') }} </span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-sm-12">
            <div class="form-group">
                <label for="mobile_no" class=" form-control-label">Phone No <span class="text-danger">*</span></label>
                <input value="{{ old('mobile_no', $user->mobile_no ?? '') }}" type="text" name="mobile_no" id="mobile_no"
                    placeholder="Phone No" class="form-control form-control-sm">
                <span style="color: red"> {{ $errors->first('mobile_no') }} </span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-sm-12">
            <div class="form-group">
                <label for="email" class=" form-control-label">Email <span class="text-danger">*</span></label>
                <input value="{{ old('email', $user->email ?? '') }}" type="email" id="email" name="email"
                    placeholder="Email" class="form-control form-control-sm">
                <span style="color: red"> {{ $errors->first('email') }} </span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-sm-12">
            <div class="form-group">
                <label for="password" class=" form-control-label">Password
                    @if ($editing)
                        <small class="text-muted">(leave blank to keep the current password)</small>
                    @else
                        <span class="text-danger">*</span>
                    @endif
                </label>
                <input type="password" name="password" id="password" placeholder="Minimum 8 characters"
                    autocomplete="new-password" class="form-control">
                <span style="color: red"> {{ $errors->first('password') }} </span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-sm-12">
            <div class="form-group">
                <label for="related_to" class=" form-control-label">Related To</label>
                <select name="related_to" id="related_to" class="form-control">
                    <option value="">None</option>
                    @foreach ($users as $item)
                        <option value="{{ $item->id }}" {{ old('related_to', $user->related_to ?? '') == $item->id ? 'selected' : '' }}>
                            {{ $item->name ?? '' }} - {{ $item->role->user_type ?? '' }}
                        </option>
                    @endforeach
                </select>
                <span style="color: red"> {{ $errors->first('related_to') }} </span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-sm-12">
            <div class="form-group">
                <label for="branch" class=" form-control-label">Branch <span class="text-danger">*</span></label>
                <select name="branch" id="branch" class="form-control">
                    <option value="">None</option>
                    @foreach ($branches as $item)
                        <option value="{{ $item->id }}" {{ old('branch', $user->branch ?? '') == $item->id ? 'selected' : '' }}>
                            {{ $item->name }}
                        </option>
                    @endforeach
                </select>
                <span style="color: red"> {{ $errors->first('branch') }} </span>
            </div>
        </div>
        @if ($editing && !empty($hasStatus))
            <div class="col-lg-4 col-md-4 col-sm-12">
                <div class="form-group">
                    <label for="status" class=" form-control-label">Account Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="1" {{ (string) old('status', $user->isActive() ? '1' : '0') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ (string) old('status', $user->isActive() ? '1' : '0') === '0' ? 'selected' : '' }}>Disabled (cannot log in)</option>
                    </select>
                    <span style="color: red"> {{ $errors->first('status') }} </span>
                </div>
            </div>
        @endif
    </div>
    <div class="row">
        <div class="col-lg-12 mb-5">
            <div class="form-group row">
                <div class="col-lg-6 mb-5">
                    <label class=" form-control-label">Profile Picture</label>
                    <div class="form-group">
                        <div class="custom-file">
                            <input type="file" name="pro_pic" class="custom-file-input" id="customFile" accept="image/*" />
                            <label class="custom-file-label" for="customFile">Select File</label>
                        </div>
                        <span style="color: red"> {{ $errors->first('pro_pic') }} </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-4 col-md-4 col-sm-12">
            <button type="submit" class="btn btn-success mr-2">Save</button>
        </div>
    </div>
</div>

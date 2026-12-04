@extends('layouts.app')

@section('eyebrow', 'Admin')
@section('title', $user->exists ? 'Edit user' : 'Add user')

@section('content')
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="panel mx-auto max-w-3xl space-y-5 p-6">
    @csrf
    @if($user->exists) @method('PUT') @endif

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="label">Name</label>
            <input class="input" name="name" value="{{ old('name', $user->name) }}" required>
        </div>
        <div>
            <label class="label">Email</label>
            <input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required>
        </div>
        <div>
            <label class="label">Role</label>
            <select class="select" name="role" required>
                @foreach(['admin'=>'Admin','professor'=>'Professor','student'=>'Student'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $user->role)===$value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Student ID / code</label>
            <input class="input" name="student_code" value="{{ old('student_code', $user->student_code) }}">
        </div>
        <div>
            <label class="label">Phone</label>
            <input class="input" name="phone" value="{{ old('phone', $user->phone) }}">
        </div>
        <div class="flex items-end">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                Active account
            </label>
        </div>
        <div>
            <label class="label">Password {{ $user->exists ? '(leave blank to keep)' : '' }}</label>
            <input class="input" type="password" name="password" {{ $user->exists ? '' : 'required' }}>
        </div>
        <div>
            <label class="label">Confirm password</label>
            <input class="input" type="password" name="password_confirmation" {{ $user->exists ? '' : 'required' }}>
        </div>
    </div>

    <div class="flex flex-wrap gap-3">
        <button class="btn-primary">Save user</button>
        <a href="{{ route('admin.users.index') }}" class="btn-secondary">Cancel</a>
    </div>
</form>
@endsection

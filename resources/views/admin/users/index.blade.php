@extends('layouts.app')

@section('eyebrow', 'Admin')
@section('title', 'Users')

@section('actions')
    <a href="{{ route('admin.users.create') }}" class="btn-primary">Add user</a>
@endsection

@section('content')
<form class="filter-bar">
    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search name, email, student ID">
    <select class="select" name="role">
        <option value="">All roles</option>
        @foreach(['admin'=>'Admin','professor'=>'Professor','student'=>'Student'] as $value => $label)
            <option value="{{ $value }}" @selected(request('role')===$value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="btn-secondary">Filter</button>
</form>

<div class="table-wrap">
    <table class="data">
        <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Student ID</th>
            <th>Status</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @foreach($users as $user)
            <tr>
                <td class="font-semibold">{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td><span class="badge badge-muted">{{ $user->roleLabel() }}</span></td>
                <td>{{ $user->student_code ?: '-' }}</td>
                <td>
                    <span class="badge {{ $user->is_active ? 'badge-ok' : 'badge-bad' }}">
                        {{ $user->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td>
                    <div class="row-actions">
                        <a class="btn-ghost btn-sm" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                        @if($user->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this user?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger-soft btn-sm">Delete</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection

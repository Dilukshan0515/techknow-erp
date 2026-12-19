@extends('layouts.erp')
@section('title', $user->exists ? 'Edit User' : 'New User')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>{{ $user->exists ? 'Edit User' : 'New User' }}</span></h1></div>
    <a href="{{ route('users.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

@include('partials.alerts')

<form method="POST" class="tk-glass tk-card" style="max-width:760px"
      action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div class="row">
        <div class="col-md-6"><x-field name="name" label="Full name" :value="$user->name" required /></div>
        <div class="col-md-6"><x-field name="email" label="Email" type="email" :value="$user->email" required /></div>
        <div class="col-md-6"><x-field name="phone" label="Phone" :value="$user->phone" /></div>
        <div class="col-md-6">
            <x-select name="role" label="Role" required>
                <option value="">Select role</option>
                @php($current = $user->exists ? $user->getRoleNames()->first() : null)
                @foreach ($roles as $r)
                    <option value="{{ $r->name }}" @selected(old('role', $current) === $r->name)>{{ $r->name }}</option>
                @endforeach
            </x-select>
        </div>
        <div class="col-md-6">
            <x-field name="password" label="{{ $user->exists ? 'New password (leave blank to keep)' : 'Password' }}" type="password" :required="!$user->exists" />
        </div>
        <div class="col-md-6"><x-field name="password_confirmation" label="Confirm password" type="password" /></div>
        <div class="col-12 mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                       @checked(old('is_active', $user->is_active))>
                <label class="form-check-label tk-muted" for="is_active">Active (can sign in)</label>
            </div>
        </div>
    </div>

    <button class="tk-btn px-4">{{ $user->exists ? 'Update' : 'Create' }} User</button>
</form>
@endsection

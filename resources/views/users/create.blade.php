@extends('layouts.app')

@section('title', 'Add User')

@section('content')
<div class="page">
    <x-page-header title="Add User" subtitle="Create a login for this application (super admins only)" />

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">User Details</div>
                <form method="POST" action="{{ route('users.store') }}" autocomplete="off">
                    @csrf

                    <div class="card-body">
                        <x-form-field name="username" label="Username" placeholder="Example: vraman_ram" maxlength="50"
                                      autocomplete="off" help="No spaces. Used to log in." />
                        <x-form-field name="password" label="Password" type="password" minlength="6" maxlength="100"
                                      autocomplete="new-password" help="At least 6 characters. Stored encrypted." />
                        <x-form-field name="password_confirmation" label="Confirm Password" type="password" minlength="6" maxlength="100"
                                      autocomplete="new-password" />
                        <x-select-field name="active" label="Status" :options="['Y' => 'Active (can log in)', 'N' => 'Inactive']" selected="Y" />

                        <div class="form-check mb-1">
                            <input type="hidden" name="IsSuperadmin" value="0">
                            <input class="form-check-input" type="checkbox" name="IsSuperadmin" id="IsSuperadmin" value="1" @checked(old('IsSuperadmin'))>
                            <label class="form-check-label" for="IsSuperadmin">Super admin</label>
                        </div>
                        <div class="form-text">Super admins see the “Add User” menu and can create users.</div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-primary">Add User</button>
                        <a href="{{ route('dashboard') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <x-data-table id="userTable" :headings="['S.N.', 'Username', 'Status', 'Super Admin', 'Created', 'Last Login']">
                @forelse ($users as $user)
                    <tr>
                        <td class="num">{{ $loop->iteration }}</td>
                        <td>{{ $user->username }}</td>
                        <td>
                            <span class="badge {{ $user->active === 'Y' ? 'badge-soft-success' : 'badge-soft-muted' }}">{{ $user->active === 'Y' ? 'Active' : 'Inactive' }}</span>
                        </td>
                        <td>{{ $user->IsSuperadmin ? 'Yes' : 'No' }}</td>
                        <td class="text-nowrap">{{ $user->created_at ? substr((string) $user->created_at, 0, 10) : '-' }}</td>
                        <td class="text-nowrap">{{ $user->last_login ? substr((string) $user->last_login, 0, 16) : '-' }}</td>
                    </tr>
                @empty
                    <x-empty-row :colspan="6" message="No users found" />
                @endforelse
            </x-data-table>
        </div>
    </div>
</div>
@endsection

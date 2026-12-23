@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<div class="page">
    <x-page-header title="User Management" subtitle="Login users of this application" />

    <x-data-table id="userListTable" :headings="['S.N.', 'Username', 'Status', 'Created', 'Last Login']">
        @forelse ($users as $user)
            <tr>
                <td class="num">{{ $loop->iteration }}</td>
                <td>{{ $user->username }}</td>
                <td>
                    <span class="badge {{ $user->active === 'Y' ? 'badge-soft-success' : 'badge-soft-muted' }}">{{ $user->active === 'Y' ? 'Active' : 'Inactive' }}</span>
                </td>
                <td class="text-nowrap">{{ $user->created_at ? substr((string) $user->created_at, 0, 10) : '-' }}</td>
                <td class="text-nowrap">{{ $user->last_login ? substr((string) $user->last_login, 0, 16) : '-' }}</td>
            </tr>
        @empty
            <x-empty-row :colspan="5" message="No users found" />
        @endforelse
    </x-data-table>
</div>
@endsection

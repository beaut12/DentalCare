
@extends('layouts.app')

@section('title', 'Face Enrollments')

@section('content')

<div class="page-header">
    <div>
        <h1>Face Enrollments</h1>
        <p>View registered accounts and reset a user's face descriptor when necessary.</p>
    </div>
</div>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Enrolled</th>
                    <th>Last Verification</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>{{ $user->full_name }}</td>
                        <td>{{ $user->username }}</td>
                        <td>{{ $user->role }}</td>
                        <td>{{ $user->enrolled ? 'Yes' : 'No' }}</td>
                        <td>{{ $user->last_status ?: '—' }}</td>
                        <td>
                            @if($user->enrolled)
                                <form
                                    method="POST"
                                    action="{{ route('face.reset', $user->id) }}"
                                    onsubmit="return confirm('Reset face enrollment for this user?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button class="btn danger">Reset</button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">No user accounts found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

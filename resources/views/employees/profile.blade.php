@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
    <h1>My Employee Profile</h1>
    <p><a href="{{ route('employees.documents.index', $employee) }}">Manage My Documents</a></p>
    <p><strong>Name:</strong> {{ auth()->user()->name }}</p>
    <p><strong>Email:</strong> {{ auth()->user()->email }}</p>
    <p><strong>Role:</strong> Employee</p>

    <form method="post" action="{{ route('employees.update', $employee) }}">
        @csrf
        @method('PUT')

        <label>Phone</label>
        <input name="phone" value="{{ old('phone', $employee->phone) }}">

        <label>Department</label>
        <select name="department_id">
            <option value="">Select department</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((string) old('department_id', $employee->department_id) === (string) $department->id)>
                    {{ $department->name }}
                </option>
            @endforeach
        </select>

        <label>Designation</label>
        <input name="designation" value="{{ old('designation', $employee->designation) }}">
        <button>Update My Profile</button>
    </form>

    <p class="muted">You can view and update only your own employee profile.</p>

    <section>
        <h2>Notifications ({{ $unreadNotificationCount }} unread)</h2>

        @forelse ($notifications as $notification)
            <article style="border:1px solid #ddd;border-radius:6px;padding:12px;margin:12px 0">
                <strong>{{ $notification->data['title'] ?? 'Employee notification' }}</strong>
                <p>{{ $notification->data['message'] ?? '' }}</p>
                <small class="muted">{{ $notification->created_at->format('d M Y, h:i A') }}</small>

                @if ($notification->read_at)
                    <p class="muted">Read</p>
                @else
                    <form method="post" action="{{ route('employee.notifications.read', $notification->id) }}">
                        @csrf
                        <button type="submit">Mark as read</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="muted">You have no notifications.</p>
        @endforelse

        {{ $notifications->links() }}
    </section>
@endsection

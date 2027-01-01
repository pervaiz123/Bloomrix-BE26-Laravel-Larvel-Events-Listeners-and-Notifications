@extends('layouts.app')

@section('title', 'Employee')

@section('content')
    <h1>{{ $employee->user->name }}</h1>
    <p><a href="{{ route('employees.documents.index', $employee) }}">Manage Documents</a></p>
    <p>Email: {{ $employee->user->email }}</p>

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
        <button>Save Employee</button>
    </form>
@endsection

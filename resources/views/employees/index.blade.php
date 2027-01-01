@extends('layouts.app')

@section('title', 'Employees')

@section('content')
    <h1>Employee Records</h1>
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Designation</th>
                <th>Action</th>
                <th>Documents</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($employees as $employee)
                <tr>
                    <td>{{ $employee->user->name }}</td>
                    <td>{{ $employee->user->email }}</td>
                    <td>{{ $employee->department?->name ?? 'Not assigned' }}</td>
                    <td>{{ $employee->designation ?? 'Not assigned' }}</td>
                    <td><a href="{{ route('employees.show', $employee) }}">View</a></td>
                    <td><a href="{{ route('employees.documents.index', $employee) }}">Documents</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection

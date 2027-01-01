@extends('layouts.app')

@section('title', 'Employee Documents')

@section('content')
    <h1>Employee Documents</h1>
    <p><strong>Employee:</strong> {{ $employee->user->name }} ({{ $employee->user->email }})</p>
    <p class="muted">Profile pictures are stored on the public disk. Resumes, certificates, and identification documents are stored privately and require an authorized download.</p>

    <h2>Upload a document</h2>
    <form method="post" action="{{ route('employees.documents.store', $employee) }}" enctype="multipart/form-data">
        @csrf
        <label for="document_type">Document type</label>
        <select id="document_type" name="document_type" required>
            <option value="">Select document type</option>
            @foreach($documentTypes as $value => $label)
                <option value="{{ $value }}" @selected(old('document_type') === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <label for="file">File</label>
        <input id="file" type="file" name="file" required>
        <p class="muted">Profile picture: JPG, JPEG, PNG, WEBP, up to 2 MB. Resume: PDF, DOC, DOCX, up to 5 MB. Educational certificate: PDF/JPG/JPEG/PNG, up to 10 MB. Identification document: PDF/JPG/JPEG/PNG, up to 5 MB.</p>
        <button type="submit">Upload Document</button>
    </form>

    <h2>Uploaded documents</h2>
    @if($documents->isEmpty())
        <p class="muted">No documents have been uploaded yet.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Document</th>
                    <th>Type</th>
                    <th>Size</th>
                    <th>Storage</th>
                    <th>Uploaded</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($documents as $document)
                    @php($fileExists = \Illuminate\Support\Facades\Storage::disk($document->disk)->exists($document->stored_path))
                    <tr>
                        <td>
                            @if($document->isPublicProfilePicture() && $fileExists)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($document->stored_path) }}" alt="Profile picture" style="width:64px;height:64px;object-fit:cover;border-radius:50%;display:block;margin-bottom:6px">
                            @endif
                            {{ $document->original_name }}
                            @unless($fileExists)<div class="error">File is missing</div>@endunless
                        </td>
                        <td>{{ $documentTypes[$document->document_type] ?? ucfirst(str_replace('_', ' ', $document->document_type)) }}</td>
                        <td>{{ number_format($document->size_bytes / 1024, 1) }} KB</td>
                        <td>{{ $document->disk === 'public' ? 'Public' : 'Private' }}</td>
                        <td>{{ $document->created_at->format('Y-m-d H:i') }}</td>
                        <td>
                            @if($fileExists)
                                <a href="{{ route('employee-documents.download', $document) }}">Download</a>
                            @else
                                <span class="muted">Unavailable</span>
                            @endif
                            <form method="post" action="{{ route('employee-documents.destroy', $document) }}" onsubmit="return confirm('Delete this document and its stored file?')" style="margin-top:8px">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(auth()->user()->isAdmin())
        <p><a href="{{ route('employees.index') }}">Back to employees</a></p>
    @else
        <p><a href="{{ route('employee.profile') }}">Back to my profile</a></p>
    @endif
@endsection

<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EmployeeDocumentController extends Controller
{
    private const DOCUMENT_TYPES = [
        'profile_picture' => 'Profile picture',
        'resume' => 'Resume',
        'educational_certificate' => 'Educational certificate',
        'identification_document' => 'Identification document',
    ];

    public function index(Employee $employee): View
    {
        $this->authorize('viewAny', [EmployeeDocument::class, $employee]);

        return view('employees.documents.index', [
            'employee' => $employee->load('user'),
            'documents' => $employee->documents()->latest()->get(),
            'documentTypes' => self::DOCUMENT_TYPES,
        ]);
    }

    public function store(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorize('create', [EmployeeDocument::class, $employee]);

        $documentType = (string) $request->input('document_type');
        $validated = $request->validate([
            'document_type' => ['required', Rule::in(array_keys(self::DOCUMENT_TYPES))],
            'file' => $this->fileRules($documentType),
        ]);

        $file = $request->file('file');
        $disk = $validated['document_type'] === 'profile_picture' ? 'public' : 'private';
        $directory = "employees/{$employee->id}/{$validated['document_type']}";
        $extension = $file->guessExtension();

        abort_unless(is_string($extension) && $extension !== '', 422, 'The uploaded file type could not be identified.');

        // A UUID is used instead of the client-supplied filename to prevent collisions
        // and prevent untrusted filenames from becoming storage paths.
        $generatedFilename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($directory, $generatedFilename, $disk);

        if (! is_string($storedPath) || $storedPath === '') {
            return back()->withErrors(['file' => 'The uploaded file could not be stored.'])->withInput();
        }

        try {
            EmployeeDocument::create([
                'employee_id' => $employee->id,
                'document_type' => $validated['document_type'],
                'original_name' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
                'stored_path' => $storedPath,
                'disk' => $disk,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'extension' => $extension,
                'size_bytes' => (int) $file->getSize(),
            ]);
        } catch (Throwable $exception) {
            // Keep storage and database state consistent when metadata cannot be saved.
            Storage::disk($disk)->delete($storedPath);
            throw $exception;
        }

        return redirect()
            ->route('employees.documents.index', $employee)
            ->with('status', 'Document uploaded successfully.');
    }

    public function download(EmployeeDocument $document): StreamedResponse|RedirectResponse
    {
        $this->authorize('download', $document);

        $disk = Storage::disk($document->disk);
        if (! $disk->exists($document->stored_path)) {
            $employee = $document->employee;
            $document->delete();

            return redirect()
                ->route('employees.documents.index', $employee)
                ->with('error', 'The stored file was missing. Its outdated document record has been removed.');
        }

        $downloadName = Str::ascii($document->original_name);
        $downloadName = $downloadName !== '' ? $downloadName : 'document.'.$document->extension;

        return $disk->download($document->stored_path, $downloadName, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(EmployeeDocument $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        $employee = $document->employee;
        // The model's deleting event removes the physical file before deleting metadata.
        $document->delete();

        return redirect()
            ->route('employees.documents.index', $employee)
            ->with('status', 'Document and stored file deleted successfully.');
    }

    private function fileRules(string $documentType): array
    {
        return match ($documentType) {
            'profile_picture' => [
                'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp', 'max:2048',
            ],
            'resume' => [
                'required', 'file', 'mimes:pdf,doc,docx',
                'extensions:pdf,doc,docx', 'max:5120',
            ],
            'educational_certificate' => [
                'required', 'file', 'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png', 'max:10240',
            ],
            'identification_document' => [
                'required', 'file', 'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png', 'max:5120',
            ],
            default => ['required', 'file'],
        };
    }
}

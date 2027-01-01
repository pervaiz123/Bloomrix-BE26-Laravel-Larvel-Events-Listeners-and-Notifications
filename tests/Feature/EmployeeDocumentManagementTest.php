<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeDocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_CONTENT = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r9sAAAAASUVORK5CYII=';

    private function employeeRecord(array $userAttributes = []): array
    {
        $user = User::factory()->create($userAttributes);
        $employee = $user->employee()->create([]);

        return [$user, $employee];
    }

    private function pngUpload(string $name = 'profile.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG_CONTENT));
    }

    private function pdfUpload(string $name = 'document.pdf', int $sizeKb = 20): UploadedFile
    {
        $content = "%PDF-1.4\n% BE24 test PDF\n".str_repeat('A', max(1, $sizeKb * 1024 - 30))."\n%%EOF";

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('private');
    }

    public function test_employee_can_upload_and_display_a_public_profile_picture_with_metadata(): void
    {
        [$user, $employee] = $this->employeeRecord();

        $response = $this->actingAs($user)->post(route('employees.documents.store', $employee), [
            'document_type' => 'profile_picture',
            'file' => $this->pngUpload(),
        ]);

        $response->assertRedirect(route('employees.documents.index', $employee));
        $this->assertDatabaseHas('employee_documents', [
            'employee_id' => $employee->id,
            'document_type' => 'profile_picture',
            'original_name' => 'profile.png',
            'disk' => 'public',
            'mime_type' => 'image/png',
            'extension' => 'png',
        ]);

        $document = EmployeeDocument::query()->firstOrFail();
        Storage::disk('public')->assertExists($document->stored_path);
        $this->assertNotSame('profile.png', basename($document->stored_path));

        $this->get(route('employees.documents.index', $employee))
            ->assertOk()
            ->assertSee('profile.png')
            ->assertSee('Uploaded documents');
    }

    public function test_resume_certificate_and_identification_files_are_stored_privately(): void
    {
        [$user, $employee] = $this->employeeRecord();

        $uploads = [
            ['resume', $this->pdfUpload('resume.pdf')],
            ['educational_certificate', $this->pdfUpload('certificate.pdf')],
            ['identification_document', $this->pdfUpload('identity.pdf')],
        ];

        foreach ($uploads as [$type, $file]) {
            $this->actingAs($user)->post(route('employees.documents.store', $employee), [
                'document_type' => $type,
                'file' => $file,
            ])->assertRedirect(route('employees.documents.index', $employee));
        }

        $this->assertDatabaseCount('employee_documents', 3);

        foreach (EmployeeDocument::all() as $document) {
            $this->assertSame('private', $document->disk);
            Storage::disk('private')->assertExists($document->stored_path);
            Storage::disk('public')->assertMissing($document->stored_path);
        }
    }

    public function test_upload_validation_rejects_wrong_mime_extension_and_oversized_files(): void
    {
        [$user, $employee] = $this->employeeRecord();

        $this->actingAs($user)->post(route('employees.documents.store', $employee), [
            'document_type' => 'profile_picture',
            'file' => $this->pdfUpload('not-an-image.pdf'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($user)->post(route('employees.documents.store', $employee), [
            'document_type' => 'profile_picture',
            'file' => $this->pngUpload('image-with-wrong-extension.pdf'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($user)->post(route('employees.documents.store', $employee), [
            'document_type' => 'resume',
            'file' => $this->pdfUpload('oversized-resume.pdf', 5121),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('employee_documents', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_storage_names_are_unique_even_when_original_names_match(): void
    {
        [$user, $employee] = $this->employeeRecord();

        foreach ([1, 2] as $iteration) {
            $this->actingAs($user)->post(route('employees.documents.store', $employee), [
                'document_type' => 'resume',
                'file' => $this->pdfUpload('same-resume.pdf'),
            ])->assertRedirect();
        }

        $paths = EmployeeDocument::query()->orderBy('id')->pluck('stored_path')->all();
        $this->assertCount(2, array_unique($paths));
        $this->assertSame('same-resume.pdf', EmployeeDocument::query()->first()->original_name);
    }

    public function test_employee_can_download_own_private_document(): void
    {
        [$user, $employee] = $this->employeeRecord();
        $path = 'employees/'.$employee->id.'/resume/private-resume.pdf';
        Storage::disk('private')->put($path, '%PDF-1.4 test');
        $document = EmployeeDocument::create([
            'employee_id' => $employee->id,
            'document_type' => 'resume',
            'original_name' => 'my-resume.pdf',
            'stored_path' => $path,
            'disk' => 'private',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 14,
        ]);

        $this->actingAs($user)->get(route('employee-documents.download', $document))
            ->assertOk()
            ->assertDownload('my-resume.pdf');
    }

    public function test_employee_cannot_view_download_or_delete_another_employees_documents(): void
    {
        [$owner, $ownerEmployee] = $this->employeeRecord();
        [, $otherEmployee] = $this->employeeRecord();
        $path = 'employees/'.$otherEmployee->id.'/resume/other.pdf';
        Storage::disk('private')->put($path, '%PDF-1.4 test');
        $document = EmployeeDocument::create([
            'employee_id' => $otherEmployee->id,
            'document_type' => 'resume',
            'original_name' => 'other.pdf',
            'stored_path' => $path,
            'disk' => 'private',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 14,
        ]);

        $this->actingAs($owner)->get(route('employees.documents.index', $otherEmployee))->assertForbidden();
        $this->actingAs($owner)->get(route('employee-documents.download', $document))->assertForbidden();
        $this->actingAs($owner)->delete(route('employee-documents.destroy', $document))->assertForbidden();

        $this->assertDatabaseHas('employee_documents', ['id' => $document->id]);
        Storage::disk('private')->assertExists($path);
    }

    public function test_admin_can_access_any_employee_document(): void
    {
        [$employeeUser, $employee] = $this->employeeRecord();
        $admin = User::factory()->admin()->create();
        $path = 'employees/'.$employee->id.'/resume/admin-access.pdf';
        Storage::disk('private')->put($path, '%PDF-1.4 test');
        $document = EmployeeDocument::create([
            'employee_id' => $employee->id,
            'document_type' => 'resume',
            'original_name' => 'admin-access.pdf',
            'stored_path' => $path,
            'disk' => 'private',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 14,
        ]);

        $this->actingAs($admin)->get(route('employees.documents.index', $employee))->assertOk();
        $this->actingAs($admin)->get(route('employee-documents.download', $document))
            ->assertOk()
            ->assertDownload('admin-access.pdf');
    }

    public function test_document_deletion_removes_both_file_and_database_record(): void
    {
        [$user, $employee] = $this->employeeRecord();
        $path = 'employees/'.$employee->id.'/resume/to-delete.pdf';
        Storage::disk('private')->put($path, '%PDF-1.4 test');
        $document = EmployeeDocument::create([
            'employee_id' => $employee->id,
            'document_type' => 'resume',
            'original_name' => 'to-delete.pdf',
            'stored_path' => $path,
            'disk' => 'private',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 14,
        ]);

        $this->actingAs($user)->delete(route('employee-documents.destroy', $document))
            ->assertRedirect(route('employees.documents.index', $employee));

        $this->assertDatabaseMissing('employee_documents', ['id' => $document->id]);
        Storage::disk('private')->assertMissing($path);
    }

    public function test_missing_file_is_reported_and_stale_metadata_is_removed(): void
    {
        [$user, $employee] = $this->employeeRecord();
        $document = EmployeeDocument::create([
            'employee_id' => $employee->id,
            'document_type' => 'resume',
            'original_name' => 'missing.pdf',
            'stored_path' => 'employees/'.$employee->id.'/resume/missing.pdf',
            'disk' => 'private',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 14,
        ]);

        $this->actingAs($user)->get(route('employee-documents.download', $document))
            ->assertRedirect(route('employees.documents.index', $employee))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('employee_documents', ['id' => $document->id]);
    }

    public function test_unknown_document_type_is_rejected(): void
    {
        [$user, $employee] = $this->employeeRecord();

        $this->actingAs($user)->post(route('employees.documents.store', $employee), [
            'document_type' => 'unknown_document',
            'file' => $this->pdfUpload(),
        ])->assertSessionHasErrors('document_type');

        $this->assertDatabaseCount('employee_documents', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_inactive_employee_cannot_access_document_management(): void
    {
        [$user, $employee] = $this->employeeRecord(['is_active' => false]);

        $this->actingAs($user)->get(route('employees.documents.index', $employee))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_deleting_employee_or_user_cleans_up_document_files(): void
    {
        [$user, $employee] = $this->employeeRecord();
        $path = 'employees/'.$employee->id.'/resume/account-document.pdf';
        Storage::disk('private')->put($path, '%PDF-1.4 test');
        $document = EmployeeDocument::create([
            'employee_id' => $employee->id,
            'document_type' => 'resume',
            'original_name' => 'account-document.pdf',
            'stored_path' => $path,
            'disk' => 'private',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 14,
        ]);

        $user->delete();

        $this->assertDatabaseMissing('employee_documents', ['id' => $document->id]);
        Storage::disk('private')->assertMissing($path);
    }
}

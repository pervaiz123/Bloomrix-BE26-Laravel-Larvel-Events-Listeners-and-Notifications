<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EmployeeDocument extends Model
{
    protected $fillable = [
        'employee_id',
        'document_type',
        'original_name',
        'stored_path',
        'disk',
        'mime_type',
        'extension',
        'size_bytes',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (EmployeeDocument $document): void {
            $disk = Storage::disk($document->disk);

            if ($disk->exists($document->stored_path) && ! $disk->delete($document->stored_path)) {
                throw new RuntimeException('The document file could not be deleted.');
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function isPublicProfilePicture(): bool
    {
        return $this->document_type === 'profile_picture' && $this->disk === 'public';
    }
}

<?php

namespace App\Models;

use App\Events\EmployeeCreated;
use App\Events\EmployeeDeleted;
use App\Events\EmployeeDepartmentChanged;
use App\Events\EmployeeUpdated;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_id',
        'phone',
        'designation',
        'joining_date',
        'salary',
        'employment_status',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'salary' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    protected static function booted(): void
    {
        static::created(function (Employee $employee): void {
            EmployeeCreated::dispatch($employee);

            if ($employee->department_id !== null) {
                EmployeeDepartmentChanged::dispatch($employee, null, (int) $employee->department_id);
            }
        });

        static::updated(function (Employee $employee): void {
            $changes = $employee->getChanges();
            unset($changes['updated_at']);

            if ($changes !== []) {
                EmployeeUpdated::dispatch($employee, $changes);
            }

            if (array_key_exists('department_id', $changes)) {
                $oldDepartmentId = $employee->getRawOriginal('department_id');
                $newDepartmentId = $employee->department_id;

                if ((string) $oldDepartmentId !== (string) $newDepartmentId) {
                    EmployeeDepartmentChanged::dispatch(
                        $employee,
                        $oldDepartmentId === null ? null : (int) $oldDepartmentId,
                        $newDepartmentId === null ? null : (int) $newDepartmentId,
                    );
                }
            }
        });

        static::deleting(function (Employee $employee): void {
            // Remove stored document files before cascading metadata deletion.
            $employee->documents()->get()->each->delete();
        });

        static::deleted(function (Employee $employee): void {
            EmployeeDeleted::dispatch($employee);
        });
    }
}

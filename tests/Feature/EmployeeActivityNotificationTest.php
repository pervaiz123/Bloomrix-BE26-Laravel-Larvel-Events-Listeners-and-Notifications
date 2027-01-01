<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeActivity;
use App\Models\User;
use App\Notifications\EmployeeActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeActivityNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_registration_triggers_activity_log_and_database_notification(): void
    {
        $this->post('/register', [
            'name' => 'Registered Employee',
            'email' => 'registered.employee@be26.test',
            'password' => 'Employee@123',
            'password_confirmation' => 'Employee@123',
        ])->assertRedirect(route('employee.profile'));

        $user = User::query()->where('email', 'registered.employee@be26.test')->firstOrFail();
        $employee = $user->employee()->firstOrFail();

        $this->assertDatabaseHas('employee_activities', [
            'employee_id' => $employee->id,
            'action' => 'employee.created',
            'employee_email' => $user->email,
        ]);

        $notification = $user->notifications()->firstOrFail();
        $this->assertSame(EmployeeActivityNotification::class, $notification->type);
        $this->assertSame('employee.created', $notification->data['event']);
    }

    public function test_department_assignment_records_activity_and_notifies_employee(): void
    {
        $user = User::factory()->create();
        $employee = $user->employee()->create();
        $department = Department::create(['name' => 'Engineering']);

        $employee->update(['department_id' => $department->id]);

        $this->assertDatabaseHas('employee_activities', [
            'employee_id' => $employee->id,
            'action' => 'employee.department_changed',
            'description' => 'Employee '.$user->name.' was assigned to Engineering.',
        ]);

        $notification = $user->notifications()
            ->where('type', EmployeeActivityNotification::class)
            ->where('data->event', 'employee.department_assigned')
            ->firstOrFail();

        $this->assertSame('employee.department_assigned', $notification->data['event']);
        $this->assertStringContainsString('Engineering', $notification->data['message']);
    }

    public function test_profile_update_records_activity_and_sends_notification(): void
    {
        $user = User::factory()->create();
        $employee = $user->employee()->create(['designation' => 'Developer']);

        $employee->update(['designation' => 'Senior Developer']);

        $this->assertDatabaseHas('employee_activities', [
            'employee_id' => $employee->id,
            'action' => 'employee.updated',
        ]);

        $notification = $user->notifications()
            ->where('type', EmployeeActivityNotification::class)
            ->where('data->event', 'employee.updated')
            ->firstOrFail();

        $this->assertSame('employee.updated', $notification->data['event']);
        $this->assertSame('Profile updated', $notification->data['title']);
    }

    public function test_api_name_only_profile_update_records_activity_and_sends_notification(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('be26-admin-test', ['*'])->plainTextToken;
        $user = User::factory()->create();
        $employee = $user->employee()->create();

        $this->withToken($token)
            ->patchJson('/api/v1/employees/'.$employee->id, ['name' => 'Updated Employee Name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Employee Name');

        $this->assertDatabaseHas('employee_activities', [
            'employee_id' => $employee->id,
            'action' => 'employee.updated',
        ]);

        $notification = $user->notifications()
            ->where('type', EmployeeActivityNotification::class)
            ->where('data->event', 'employee.updated')
            ->firstOrFail();

        $this->assertSame('employee.updated', $notification->data['event']);
    }

    public function test_employee_deletion_is_logged_after_employee_and_user_are_deleted(): void
    {
        $user = User::factory()->create();
        $employee = $user->employee()->create();
        $employeeId = $employee->id;
        $employeeName = $user->name;
        $employeeEmail = $user->email;

        $user->delete();

        $this->assertDatabaseMissing('employees', ['id' => $employeeId]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('employee_activities', [
            'employee_id' => $employeeId,
            'action' => 'employee.deleted',
            'employee_name' => $employeeName,
            'employee_email' => $employeeEmail,
        ]);
    }

    public function test_employee_portal_displays_notifications_and_marks_them_as_read(): void
    {
        $user = User::factory()->create();
        $employee = $user->employee()->create();
        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->get(route('employee.profile'))
            ->assertOk()
            ->assertSee('Notifications')
            ->assertSee('Employee registration completed');

        $this->actingAs($user)
            ->post(route('employee.notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_employee_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = User::factory()->create();
        $owner->employee()->create();
        $notification = $owner->notifications()->firstOrFail();

        $anotherEmployee = User::factory()->create();
        $anotherEmployee->employee()->create();

        $this->actingAs($anotherEmployee)
            ->post(route('employee.notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_employee_created_event_runs_separate_activity_and_notification_listeners(): void
    {
        $user = User::factory()->create();
        $employee = $user->employee()->create();

        $this->assertSame(1, EmployeeActivity::query()
            ->where('employee_id', $employee->id)
            ->where('action', 'employee.created')
            ->count());

        $this->assertSame(1, $user->notifications()
            ->where('type', EmployeeActivityNotification::class)
            ->where('data->event', 'employee.created')
            ->count());
    }
}

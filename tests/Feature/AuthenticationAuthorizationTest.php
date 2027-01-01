<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\TestCase;

class AuthenticationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_register_but_cannot_register_as_admin(): void
    {
        $this->post('/register', ['name'=>'New Employee','email'=>'new@be24.test','password'=>'Employee@123','password_confirmation'=>'Employee@123','role'=>'admin'])
            ->assertRedirect(route('employee.profile'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email'=>'new@be24.test','role'=>'employee','is_active'=>1]);
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create(['role'=>'employee','is_active'=>true]);
        $this->post('/login', ['email'=>$user->email,'password'=>'password','remember'=>'1'])->assertRedirect(route('employee.profile'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create(['is_active'=>false]);
        $this->post('/login', ['email'=>$user->email,'password'=>'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_employee_can_view_own_profile_but_not_another_employee_record(): void
    {
        $first = User::factory()->create(['role'=>'employee']); $firstEmployee = Employee::create(['user_id'=>$first->id]);
        $second = User::factory()->create(['role'=>'employee']); $secondEmployee = Employee::create(['user_id'=>$second->id]);
        $this->actingAs($first)->get(route('employees.show',$firstEmployee))->assertOk();
        $this->actingAs($first)->get(route('employees.show',$secondEmployee))->assertForbidden();
        $this->actingAs($first)->put(route('employees.update',$secondEmployee), ['department'=>'Finance'])->assertForbidden();
    }

    public function test_employee_cannot_access_admin_pages(): void
    {
        $employee = User::factory()->create(['role'=>'employee']);
        $this->actingAs($employee)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($employee)->get(route('employees.index'))->assertForbidden();
    }

    public function test_admin_can_access_admin_pages_and_update_employee(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $employee = User::factory()->create(['role'=>'employee']);
        $record = Employee::create(['user_id'=>$employee->id]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $department = Department::create(['name' => 'Engineering']);
        $this->actingAs($admin)->put(route('employees.update',$record), ['department_id'=>$department->id])->assertSessionHas('status');
        $this->assertDatabaseHas('employees', ['id'=>$record->id,'department_id'=>$department->id]);
    }

    public function test_password_reset_link_can_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email'=>$user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_user_can_reset_password_with_valid_reset_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email'=>$user->email]);
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });
        $this->post(route('password.store'), [
            'token'=>$token, 'email'=>$user->email,
            'password'=>'NewSecure@123', 'password_confirmation'=>'NewSecure@123',
        ])->assertRedirect(route('login'));
        $this->post('/login', ['email'=>$user->email, 'password'=>'NewSecure@123'])->assertRedirect(route('employee.profile'));
    }

    public function test_inactive_account_is_logged_out_from_protected_area(): void
    {
        $user = User::factory()->create(['role'=>'employee','is_active'=>false]);
        $this->actingAs($user)->get(route('employee.profile'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}

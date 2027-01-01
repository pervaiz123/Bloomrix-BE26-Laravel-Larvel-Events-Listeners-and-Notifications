<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSanctumAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function employeeRecord(User $user, ?Department $department = null): Employee
    {
        $department ??= Department::firstOrCreate(
            ['name' => 'Engineering'],
            ['description' => 'Engineering department.']
        );

        return $user->employee()->create([
            'department_id' => $department->id,
            'phone' => '03001234567',
            'designation' => 'Software Engineer',
        ]);
    }

    private function loginToken(User $user): string
    {
        return $user->createToken('feature-test', ['*'])->plainTextToken;
    }

    public function test_active_admin_can_login_and_receive_a_hashed_expiring_token(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
            'device_name' => 'Postman Admin',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $admin->id)
            ->assertJsonPath('data.user.role', 'admin')
            ->assertJsonPath('data.abilities.0', 'employees:read:any');

        $plainTextToken = $response->json('data.token');
        $this->assertIsString($plainTextToken);
        $this->assertNotSame('', $plainTextToken);

        $storedToken = $admin->tokens()->latest('id')->firstOrFail();
        $tokenSecret = explode('|', $plainTextToken, 2)[1];
        $this->assertSame(hash('sha256', $tokenSecret), $storedToken->token);
        $this->assertNotNull($storedToken->expires_at);
        $this->assertEqualsCanonicalizing([
            'employees:read:any',
            'employees:create',
            'employees:update:any',
            'employees:delete',
            'departments:read',
        ], $storedToken->abilities);

        $this->withToken($plainTextToken)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $admin->id)
            ->assertJsonMissingPath('data.password');
    }



    public function test_employee_login_receives_only_self_service_abilities(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $employee->email,
            'password' => 'password',
            'device_name' => 'Employee Postman',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.role', 'employee')
            ->assertJsonPath('data.abilities.0', 'employees:read:self');

        $abilities = $response->json('data.abilities');
        $this->assertContains('employees:update:self', $abilities);
        $this->assertContains('departments:read', $abilities);
        $this->assertNotContains('employees:read:any', $abilities);
        $this->assertNotContains('employees:delete', $abilities);
    }

    public function test_all_employee_data_routes_require_a_bearer_token(): void
    {
        $employeeUser = User::factory()->create(['role' => 'employee']);
        $employee = $this->employeeRecord($employeeUser);
        $departmentId = $employee->department_id;

        $this->getJson('/api/v1/employees')->assertUnauthorized();
        $this->postJson('/api/v1/employees', [])->assertUnauthorized();
        $this->getJson('/api/v1/employees/'.$employee->id)->assertUnauthorized();
        $this->patchJson('/api/v1/employees/'.$employee->id, [])->assertUnauthorized();
        $this->deleteJson('/api/v1/employees/'.$employee->id)->assertUnauthorized();
        $this->getJson('/api/v1/departments/'.$departmentId.'/employees')->assertUnauthorized();
    }

    public function test_invalid_credentials_are_rejected_without_issuing_a_token(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_missing_and_invalid_tokens_receive_json_401_responses(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated. A valid bearer token is required.');

        $this->withToken('this-is-not-a-valid-token')->getJson('/api/v1/employees')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->admin()->create();
        $firstToken = $user->createToken('postman-current', ['*'])->plainTextToken;
        $secondToken = $user->createToken('other-device', ['*'])->plainTextToken;
        $currentTokenId = $user->tokens()->where('name', 'postman-current')->value('id');

        $this->withToken($firstToken)->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $currentTokenId]);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'other-device']);

        $this->withToken($firstToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->withToken($secondToken)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_employee_token_can_only_view_and_update_its_own_employee_record(): void
    {
        $employeeUser = User::factory()->create(['role' => 'employee']);
        $ownEmployee = $this->employeeRecord($employeeUser);
        $otherUser = User::factory()->create(['role' => 'employee']);
        $otherEmployee = $this->employeeRecord($otherUser);
        $token = $employeeUser->createToken('employee-app', [
            'employees:read:self',
            'employees:update:self',
            'departments:read',
        ])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/employees/'.$ownEmployee->id)
            ->assertOk()
            ->assertJsonPath('data.id', $ownEmployee->id);

        $this->withToken($token)->getJson('/api/v1/employees/'.$otherEmployee->id)
            ->assertForbidden();

        $this->withToken($token)->patchJson('/api/v1/employees/'.$ownEmployee->id, [
            'designation' => 'Senior Software Engineer',
        ])->assertOk()
            ->assertJsonPath('data.designation', 'Senior Software Engineer');

        $this->withToken($token)->patchJson('/api/v1/employees/'.$otherEmployee->id, [
            'designation' => 'Unauthorized Change',
        ])->assertForbidden();

        $this->withToken($token)->getJson('/api/v1/employees')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/departments/'.$ownEmployee->department_id.'/employees')
            ->assertForbidden();
    }

    public function test_employee_token_cannot_create_or_delete_employee_records(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);
        $ownRecord = $this->employeeRecord($employee);
        $token = $employee->createToken('employee-app', [
            'employees:read:self',
            'employees:update:self',
            'departments:read',
        ])->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/employees', [
            'name' => 'Blocked User',
            'email' => 'blocked@be24.test',
            'password' => 'StrongPass@123',
            'password_confirmation' => 'StrongPass@123',
            'department_id' => $ownRecord->department_id,
            'designation' => 'Developer',
        ])->assertForbidden();

        $this->withToken($token)->deleteJson('/api/v1/employees/'.$ownRecord->id)
            ->assertForbidden();
    }

    public function test_admin_token_can_access_protected_employee_and_department_apis(): void
    {
        $admin = User::factory()->admin()->create();
        $employeeUser = User::factory()->create(['role' => 'employee']);
        $employee = $this->employeeRecord($employeeUser);
        $token = $this->loginToken($admin);

        $this->withToken($token)->getJson('/api/v1/employees')->assertOk();
        $this->withToken($token)->getJson('/api/v1/employees/'.$employee->id)->assertOk();
        $this->withToken($token)->getJson('/api/v1/departments')->assertOk();
        $this->withToken($token)->getJson('/api/v1/departments/'.$employee->department_id.'/employees')
            ->assertOk();
    }

    public function test_revoked_token_cannot_access_employee_endpoints(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $this->loginToken($admin);
        $admin->tokens()->delete();

        $this->withToken($token)->getJson('/api/v1/employees')->assertUnauthorized();
    }

    public function test_expired_token_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $expiredToken = $admin->createToken('expired-token', ['*'], now()->subMinute())->plainTextToken;

        $this->withToken($expiredToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_deactivated_account_tokens_are_revoked_on_the_next_api_request(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $this->loginToken($admin);
        $admin->forceFill(['is_active' => false])->save();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertForbidden();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}

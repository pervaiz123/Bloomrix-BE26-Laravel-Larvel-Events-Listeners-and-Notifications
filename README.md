# BE26 — Laravel Events, Listeners, and Notifications

BE26 continues the Employee Management application from BE25. It reuses the existing employee model, employee CRUD operations, Sanctum authentication, and employee portal. It adds only the employee lifecycle events, activity records, database notifications, and employee notification controls required by this assignment.

## Requirements

- PHP 8.3 or newer
- Composer
- MySQL from XAMPP

## Installation — Windows / XAMPP

Extract the project to:

`C:\xampp\htdocs\Bloomrix_PHP\Laravel\BE-26`

Create a MySQL database named `be26_employee_management`, or allow Laravel to create it when prompted. Set `DB_PASSWORD` in `.env` to the password configured for your local MySQL account. Then run these commands in CMD:

```cmd
cd /d C:\xampp\htdocs\Bloomrix_PHP\Laravel\BE-26
composer install
if not exist .env copy .env.example .env
C:\xampp\php\php.exe artisan key:generate
C:\xampp\php\php.exe artisan optimize:clear
C:\xampp\php\php.exe artisan migrate --seed
C:\xampp\php\php.exe artisan test
C:\xampp\php\php.exe artisan route:list --path=employee
C:\xampp\php\php.exe artisan event:list
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8026
```

Application URL: `http://127.0.0.1:8026`

## Employee events

The `Employee` model dispatches these application events from its Eloquent lifecycle:

| Event | Trigger |
|---|---|
| `EmployeeCreated` | An employee profile is created, including web registration and the employee API. |
| `EmployeeUpdated` | An employee profile field changes, or the API changes the linked user's name/email. |
| `EmployeeDeleted` | An employee profile is deleted, including deletion through its linked user account. |
| `EmployeeDepartmentChanged` | A department is assigned, changed, or removed. A department assigned during creation is treated as the initial assignment. |

Events are dispatched synchronously from the Eloquent lifecycle. In transaction-wrapped API operations, activity-log and notification inserts participate in the same transaction as the employee change. Laravel 13 automatically discovers the typed listener methods in `app/Listeners`; the union-typed activity listener handles the four employee events.

## Listeners and responsibilities

| Event | Activity listener | Notification listener |
|---|---|---|
| `EmployeeCreated` | `LogEmployeeActivity` | `NotifyEmployeeCreated` |
| `EmployeeUpdated` | `LogEmployeeActivity` | `NotifyEmployeeProfileUpdated` |
| `EmployeeDeleted` | `LogEmployeeActivity` | — |
| `EmployeeDepartmentChanged` | `LogEmployeeActivity` | `NotifyEmployeeDepartmentAssigned` |

`EmployeeCreated` demonstrates one event triggering two separate listeners: one writes an activity record and the other creates a database notification. Activity logging and notification delivery are separate responsibilities.

Listeners are synchronous. Database notifications use Laravel's `database` channel; no mail or broadcast delivery is configured for this assignment.

The BE25 API documentation, OpenAPI specification, and Postman collection remain in `docs/` and `postman/` for the inherited API endpoints.

## Activity log

The `employee_activities` table records:

- Employee reference, name, and email snapshot.
- The authenticated actor (when available).
- Event action and a readable description.
- Relevant changed values or department transition details.
- Creation and update timestamps.

The employee reference is retained as an indexed value without a cascading foreign key, so the deletion activity remains available after an employee record is removed. The actor foreign key is set to `NULL` if that user account is deleted.

## Database notifications and employee portal

The `notifications` table uses Laravel's standard UUID notification structure. The `EmployeeActivityNotification` sends database notifications for:

- New employee registration/profile creation.
- Assignment to a department.
- Employee profile updates.

Employees see their latest notifications and unread count on:

`GET /employee/profile`

Unread notifications have a **Mark as read** action:

`POST /employee/notifications/{notification}/read`

The mark-as-read controller looks up the notification through the authenticated user's notification relationship. A user cannot mark another employee's notification as read.

## Seeded credentials

| Role | Email | Password |
|---|---|---|
| Admin | `admin@be24.test` | `Admin@12345` |
| Employee | `employee@be24.test` | `Employee@12345` |

The sample employee is assigned to Engineering. Seed-time employee creation also generates its activity and database notifications, allowing the employee portal notification area to be inspected immediately after login.

## Automated tests

Run:

```cmd
C:\xampp\php\php.exe artisan test
```

The BE26 feature tests cover employee-created, employee-updated, employee-deleted, and department-changed events; activity-log persistence; database notification creation; multiple listeners for one event; portal display; mark-as-read; and notification ownership.

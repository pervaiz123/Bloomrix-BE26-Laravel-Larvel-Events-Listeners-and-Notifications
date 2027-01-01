# BE25 API Documentation

## Base URL and authentication

Base URL: `http://127.0.0.1:8026/api/v1`

All endpoints below are relative to the base URL. Except for login, endpoints require:

```http
Accept: application/json
Authorization: Bearer YOUR_ACCESS_TOKEN
```

Obtain an admin token with `POST /auth/login`. Employee listing requires an active admin bearer token with the `employees:read:any` ability.

## Consistent response formats

Successful single-resource response:

```json
{
  "success": true,
  "message": "Employee retrieved successfully.",
  "data": {
    "id": 1,
    "name": "BE24 Sample Employee",
    "email": "employee@be24.test",
    "phone": null,
    "designation": "Software Engineer",
    "joining_date": "2024-01-15",
    "salary": "85000.00",
    "employment_status": "active",
    "department": {
      "id": 1,
      "name": "Engineering",
      "description": "Software development and engineering."
    }
  }
}
```

Paginated employee response (abbreviated):

```json
{
  "success": true,
  "message": "Employees retrieved successfully.",
  "data": [
    {
      "id": 1,
      "name": "BE24 Sample Employee",
      "email": "employee@be24.test",
      "phone": null,
      "designation": "Software Engineer",
      "joining_date": "2024-01-15",
      "salary": "85000.00",
      "employment_status": "active",
      "department": {
        "id": 1,
        "name": "Engineering",
        "description": "Software development and engineering."
      }
    }
  ],
  "links": {
    "first": "http://127.0.0.1:8026/api/v1/employees?page=1",
    "last": "http://127.0.0.1:8026/api/v1/employees?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "path": "http://127.0.0.1:8026/api/v1/employees",
    "per_page": 10,
    "to": 1,
    "total": 1
  }
}
```

Validation error (`422`):

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "sort_by": ["The selected sort by is invalid."]
  }
}
```

Other standard errors:

| Status | Meaning | Response message |
|---|---|---|
| `401` | Missing, invalid, expired, or revoked token | `Unauthenticated. A valid bearer token is required.` |
| `403` | Authenticated user or token lacks permission | `This action is not authorized.` |
| `404` | Employee or department does not exist | `The requested resource was not found.` |
| `422` | Invalid request parameter or body | `The given data was invalid.` |

## Endpoint response examples

### POST `/auth/login` — `200`

```json
{
  "success": true,
  "message": "Login successful.",
  "data": {
    "token": "1|plain-text-token",
    "token_type": "Bearer",
    "expires_at": "2027-01-01T00:00:00.000000Z",
    "user": { "id": 1, "name": "BE24 Administrator", "email": "admin@be24.test", "role": "admin" },
    "abilities": ["employees:read:any", "employees:create", "employees:update:any", "employees:delete", "departments:read"]
  }
}
```

### GET `/auth/me` — `200`

```json
{
  "success": true,
  "message": "Authenticated user retrieved successfully.",
  "data": { "id": 1, "name": "BE24 Administrator", "email": "admin@be24.test", "role": "admin" }
}
```

### POST `/auth/logout` — `200`

```json
{
  "success": true,
  "message": "Logged out successfully. The current access token has been revoked.",
  "data": null
}
```

### Employee create, show, and update — `201` / `200`

`POST /employees` returns the employee resource shown in the single-resource example above with HTTP `201`. `GET /employees/{employee}`, `PUT /employees/{employee}`, and `PATCH /employees/{employee}` return that same resource structure with HTTP `200`. The message describes the operation.

### DELETE `/employees/{employee}` — `200`

```json
{
  "success": true,
  "message": "Employee deleted successfully.",
  "data": null
}
```

### GET `/departments` — `200`

```json
{
  "success": true,
  "message": "Departments retrieved successfully.",
  "data": [{ "id": 1, "name": "Engineering", "description": "Software development and engineering." }],
  "links": { "first": "http://127.0.0.1:8026/api/v1/departments?page=1", "last": "http://127.0.0.1:8026/api/v1/departments?page=1", "prev": null, "next": null },
  "meta": { "current_page": 1, "from": 1, "last_page": 1, "path": "http://127.0.0.1:8026/api/v1/departments", "per_page": 10, "to": 1, "total": 1 }
}
```

### GET `/departments/{department}` — `200`

```json
{
  "success": true,
  "message": "Department retrieved successfully.",
  "data": { "id": 1, "name": "Engineering", "description": "Software development and engineering." }
}
```

### GET `/departments/{department}/employees` — `200`

Returns the same paginated employee resource and pagination metadata shown in the employee-list example, with the message `Department employees retrieved successfully.`

## Authentication endpoints

### POST `/auth/login`

Public. Request a bearer token.

Request body:

```json
{
  "email": "admin@be24.test",
  "password": "Admin@12345",
  "device_name": "Postman Admin"
}
```

Success `200` response includes `data.token`, `data.token_type`, `data.expires_at`, `data.user`, and `data.abilities`.

### GET `/auth/me`

Requires a valid active bearer token. Returns the authenticated user in `data`.

### POST `/auth/logout`

Requires a valid bearer token. Revokes only the token used for this request. Returns `data: null`.

## Employee endpoints

### GET `/employees`

Requires the admin `employees:read:any` ability. Returns paginated employee resources with their department details.

| Query parameter | Type | Rules / behaviour |
|---|---|---|
| `search` | string | Optional; maximum 100 characters; searches user name OR email |
| `department_id` | integer | Optional; must exist in `departments`; exclusive with `department_ids[]` |
| `department_ids[]` | integer array | Optional; 1–50 distinct IDs, each must exist; matches any selected department |
| `designation` | string | Optional; exact match against employee designation; max 100 characters |
| `joining_date_from` | date | Optional inclusive lower bound; `YYYY-MM-DD` |
| `joining_date_to` | date | Optional inclusive upper bound; `YYYY-MM-DD`; not before `joining_date_from` |
| `employment_status` | string | Optional; `active`, `inactive`, or `on_leave` |
| `sort_by` | string | Optional; `name`, `joining_date`, or `salary`; default `name` |
| `sort_direction` | string | Optional; `asc` or `desc`; default `asc` |
| `per_page` | integer | Optional; 1–100; default 10 |
| `page` | integer | Optional; minimum 1; default 1 |

Filter logic:

- Search matches `user.name` OR `user.email` inside one grouped condition.
- Multiple department IDs use `IN`, meaning an employee may belong to any selected department.
- Different filter categories are combined using AND.
- Sorting is limited to the three allow-listed fields; employee ID is used as a stable tie-breaker.
- Pagination links preserve the applied query parameters.
- `per_page` is the query limit; the offset is calculated as `(page - 1) * per_page`.

Examples:

```http
GET /employees?search=alex
GET /employees?department_id=1
GET /employees?department_ids%5B%5D=1&department_ids%5B%5D=2
GET /employees?designation=Software%20Engineer
GET /employees?joining_date_from=2024-01-01&joining_date_to=2025-12-31
GET /employees?employment_status=active
GET /employees?sort_by=name&sort_direction=asc
GET /employees?sort_by=joining_date&sort_direction=desc
GET /employees?sort_by=salary&sort_direction=desc
GET /employees?department_ids%5B%5D=1&department_ids%5B%5D=2&designation=Software%20Engineer&employment_status=active&per_page=5&page=1
```

### POST `/employees`

Requires `employees:create`. Creates an employee and associated user.

Request body:

```json
{
  "name": "Alex Smith",
  "email": "alex.smith@example.test",
  "password": "StrongPass@123",
  "password_confirmation": "StrongPass@123",
  "phone": "03001234567",
  "department_id": 1,
  "designation": "Software Engineer",
  "joining_date": "2025-02-01",
  "salary": 95000,
  "employment_status": "active"
}
```

Required fields remain `name`, `email`, `password`, `password_confirmation`, `department_id`, and `designation`. `phone`, `joining_date`, `salary`, and `employment_status` are optional. Salary must be non-negative. A successful response is `201` and returns an employee resource.

### GET `/employees/{employee}`

Requires admin access or the owning employee's permitted token. Returns one employee resource including department and designation fields.

### PUT/PATCH `/employees/{employee}`

Requires admin access or the owning employee's permitted token. Updates the employee and associated user. The existing required-field behaviour for PUT and partial-field behaviour for PATCH remain unchanged. The optional listing fields `joining_date`, `salary`, and `employment_status` may also be supplied.

### DELETE `/employees/{employee}`

Requires `employees:delete`. Deletes the employee and associated user. Returns a successful response with `data: null`.

## Department endpoints

### GET `/departments`

Requires `departments:read`. Returns a paginated list of department resources.

### GET `/departments/{department}`

Requires `departments:read`. Returns one department resource.

### GET `/departments/{department}/employees`

Requires `employees:read:any`. Returns a paginated list of employees belonging to the specified department.

## Postman collection

Import `postman/BE25_Advanced_API.postman_collection.json`. Run **Login Admin** first. The login test script stores the token in the collection variable `adminToken`; the remaining protected requests use that variable.

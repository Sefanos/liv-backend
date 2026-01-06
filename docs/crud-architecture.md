# Enterprise CRUD Architecture - Final Design

This document captures the complete enterprise-level Laravel CRUD architecture with declarative configuration, hook system, query builders, model concerns, and clean separation of responsibilities.

## Goals
- **Zero-boilerplate CRUD**: Services only declare configuration, no method overrides
- **Declarative hook system**: Hooks defined as array configuration
- **Query builder abstraction**: Reusable filters, sorts, includes via model concerns
- **Clean controllers**: Dumb controllers that only delegate to services
- **Versioned API structure**: Support for API versioning (v1, v2, etc.)
- **Production-ready**: Contracts, repositories, actions, observers, caching

## Service Example (The End Goal)

```php
<?php

namespace App\Services\Users;

use App\Contracts\Crud\CrudServiceInterface;
use App\Models\User;
use App\Services\Users\Hooks\HashPasswordHook;
use App\Services\Users\Hooks\SendWelcomeEmailHook;
use App\Services\Crud\CrudService;
use Illuminate\Database\Eloquent\Builder;

class UserCrudService extends CrudService implements CrudServiceInterface
{
    protected function model(): string
    {
        return User::class;
    }

    protected function query(): Builder
    {
        return User::query()->with(['profile', 'roles']);
    }

    protected function hooks(): array
    {
        return [
            'store.before' => [HashPasswordHook::class],
            'store.after' => [SendWelcomeEmailHook::class],
            'update.before' => [HashPasswordHook::class],
        ];
    }
}
```

**That's it!** No CRUD methods to write. The base `CrudService` handles everything.

## Recommended Spatie Packages
- `spatie/laravel-data` — typed DTOs for request/response mapping (optional but recommended).
- `spatie/laravel-permission` — roles & permissions for access control (optional).
- `spatie/laravel-activitylog` — audit logging for create/update/delete hooks (optional).

Install commands (run in project root):

```bash
composer require spatie/laravel-query-builder
composer require spatie/laravel-data
composer require spatie/laravel-permission
composer require spatie/laravel-activitylog
```

## High-level architecture

- Controllers: Minimal `CrudController` base. Controllers only validate requests (or map to DTOs) and call services.
- Services: `CrudService` base that performs CRUD flows, uses `CrudTrait` for the core operations, and exposes protected hooks.
- Traits: `CrudTrait` contains the concrete QueryBuilder-based CRUD operations (`index, show, create, update, delete`).
- Hooks: `beforeXxx` / `afterXxx` protected methods on the service (or configurable closures) that child services override.
- Requests/DTOs: **Use `spatie/laravel-data` DTOs for validation and typed mapping** (chosen for this project).
- Events/Logging: Use after-hooks to dispatch events and record activity logs.
- Pagination: **Index will return paginated results** (default: 15 per page, configurable per service).

## Hook lifecycle (recommended)

- index: `beforeIndex(array $params)` → perform `index()` → `afterIndex(Paginator $result)` (returns paginated collection)
- show: `beforeShow($id)` → perform `show($id)` → `afterShow(Model $model)`
- create: `beforeCreate(array $data)` → transaction → `create($data)` → `afterCreate(Model $model)`
- update: `beforeUpdate(Model $model, array $data)` → transaction → `update($model, $data)` → `afterUpdate(Model $model)`
- delete: `beforeDelete(Model $model)` → transaction → `delete($model)` → `afterDelete(Model $model)`

Notes: Wrap `create`/`update`/`delete` in DB transactions; if a before-hook throws, abort; after-hook runs inside same transaction or just after commit depending on needs.

## File / Class map (suggested)

- `app/Traits/CrudTrait.php` — core CRUD implementations using `QueryBuilder` for `index`/`show`.
- `app/Services/CrudService.php` — uses `CrudTrait`, defines `$modelClass`, and protected hook methods.
- `app/Http/Controllers/CrudController.php` — thin base controller to call service methods and return standardized JSON responses.
- `app/Services/UserService.php` — example service: `protected string $modelClass = \App\Models\User::class`.
- `app/Http/Controllers/UserController.php` — controller delegating to `UserService`.
- `app/Http/Requests/*` or `app/DTOs/*` — validation and typed data mapping.

## Example responsibilities

- `CrudTrait::index($params)`
  - Build `QueryBuilder::for($this->modelClass::query())`
  - Apply allowed filters, sorts, includes (configured by the concrete service)
  - Return a paginator or collection

- `CrudService` responsibilities
  - Expose configuration: `protected array $allowedFilters`, `protected array $allowedIncludes`, `protected array $allowedSorts`
  - Wrap write operations in transactions
  - Provide hooks the child service overrides

## Validation / DTOs (chosen approach)
- **Use `spatie/laravel-data` DTOs throughout** for create/update operations.
- DTOs handle validation via rules() method, type casting, and transformation.
- Controller receives HTTP request → maps to DTO → passes to service.
- Service receives typed DTO instance, eliminates need for manual validation in controller.

## Responses & Resources
- Use Laravel Resources (`JsonResource`) in after-hooks or controller to transform models to API shape.

## Testing strategy
- Unit tests for `CrudService` hook invocation order (mock model & DB interactions).
- Integration tests for `UserController` endpoints verifying QueryBuilder filters and permissions.

## Implementation Plan (Step-by-step)

### Phase 1: Base Infrastructure
1. **Create `app/Traits/CrudTrait.php`**
   - Methods: `index(array $params = [])`, `show($id)`, `create(array $data)`, `update($id, array $data)`, `destroy($id)`
   - Uses `QueryBuilder::for($this->modelClass::query())` for index/show
   - Index returns paginated results via `->paginate($this->perPage)`
   - Show uses `->find($id)` or throws ModelNotFoundException
   - All methods expect `$this->modelClass` property to be set

2. **Create `app/Services/CrudService.php`** (base abstract class)
   - Properties:
     - `protected string $modelClass` (abstract, child must set)
     - `protected int $perPage = 15` (configurable per service)
     - `protected array $allowedFilters = []` (for QueryBuilder)
     - `protected array $allowedIncludes = []` (for eager loading)
     - `protected array $allowedSorts = []` (for sorting)
   - Uses `CrudTrait`
   - Hook methods (protected, overridable by child services):
     - `beforeIndex(array $params): void`
     - `afterIndex(LengthAwarePaginator $result): void`
     - `beforeShow($id): void`
     - `afterShow(Model $model): void`
     - `beforeCreate(array $data): void`
     - `afterCreate(Model $model): void`
     - `beforeUpdate(Model $model, array $data): void`
     - `afterUpdate(Model $model): void`
     - `beforeDelete(Model $model): void`
     - `afterDelete(Model $model): void`
   - Public wrapper methods: `index()`, `show()`, `store()`, `update()`, `delete()` that call trait methods with hook injection
   - Wrap write operations in DB::transaction()

3. **Create `app/Http/Controllers/CrudController.php`** (thin base controller)
   - Methods: `index(Request $request)`, `show($id)`, `store(Request $request)`, `update($id, Request $request)`, `destroy($id)`
   - Each method calls corresponding service method and returns JSON
   - Uses dependency injection to receive the appropriate service (resolved via container)
   - Returns standardized response: `['success' => true, 'data' => $result]` or `['success' => false, 'message' => $error]`

### Phase 2: DTOs & Data Transfer
4. **Create `app/DTOs/BaseDTO.php`** (or use spatie/laravel-data directly)
   - Base DTO using `Spatie\LaravelData\Data`
   - Defines common patterns (timestamps, soft-deletes aware if needed)

5. **Create `app/DTOs/CreateUserData.php` & `app/DTOs/UpdateUserData.php`** (example DTOs)
   - Extend `BaseDTO` or `Spatie\LaravelData\Data`
   - Define properties with types and validation rules
   - Example:
     ```php
     class CreateUserData extends Data {
         public function __construct(
             public string $name,
             public string $email,
             public string $password,
         ) {}
         
         public static function rules(): array {
             return [
                 'name' => 'required|string|max:255',
                 'email' => 'required|email|unique:users',
                 'password' => 'required|string|min:8',
             ];
         }
     }
     ```

### Phase 3: Example Implementation (User)
6. **Create `app/Services/UserService.php`**
   - Extends `CrudService`
   - Set `protected string $modelClass = User::class`
   - Set `protected array $allowedFilters = ['name', 'email', 'created_at']`
   - Set `protected array $allowedIncludes = ['profile', 'roles']` (if relationships exist)
   - Set `protected array $allowedSorts = ['name', 'email', 'created_at']`
   - Override hooks as needed:
     - `afterCreate(Model $model)`: emit `UserCreated` event
     - `afterUpdate(Model $model)`: emit `UserUpdated` event
     - `afterDelete(Model $model)`: emit `UserDeleted` event

7. **Create `app/Http/Controllers/UserController.php`**
   - Extend `CrudController`
   - Inject `UserService` in constructor
   - Store in `protected UserService $service`
   - Use parent methods or override if custom logic needed (e.g., special responses)
   - Wire to resolve service via container

8. **Create `routes/api.php` routes**
   ```php
   Route::apiResource('users', UserController::class);
   ```

### Phase 4: Testing & Documentation
9. **Create `tests/Feature/UserCrudTest.php`**
   - Test `GET /api/users` (index with pagination, filters, sorts)
   - Test `GET /api/users/{id}` (show)
   - Test `POST /api/users` (store with DTO validation)
   - Test `PUT /api/users/{id}` (update with DTO validation)
   - Test `DELETE /api/users/{id}` (destroy)
   - Verify hooks are called in correct order
   - Verify events are dispatched

10. **Create `tests/Unit/UserServiceTest.php`**
    - Mock User model
    - Test hook invocation order
    - Test transaction rollback on failure

### Phase 5: Enhancing & Scaling
11. **Add ResourceCollection & Resource classes** (for response transformation)
    - `app/Http/Resources/UserResource.php`
    - `app/Http/Resources/UserCollection.php`
    - Transform paginated results in `afterIndex` hook or controller

12. **Optional: Add ActivityLog in hooks**
    - Use `spatie/laravel-activitylog` to log create/update/delete in after-hooks
    - `activity()->log('User created', ...)`

13. **Optional: Add Permission checks**
    - Use `spatie/laravel-permission` in before-hooks to guard operations
    - `$this->authorize('create', User::class)` in `beforeCreate`

## Quick Scaffolding Checklist
- [ ] Phase 1: CrudTrait, CrudService, CrudController
- [ ] Phase 2: BaseDTO, CreateUserData, UpdateUserData
- [ ] Phase 3: UserService, UserController, API routes
- [ ] Phase 4: Feature & Unit tests
- [ ] Phase 5: Resources, ActivityLog, Permissions (if needed)

## Next Steps
I will now scaffold all files from Phase 1–3 to provide a working User CRUD with pagination and spatie/laravel-data DTOs.

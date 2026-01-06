# Enterprise CRUD Architecture - Complete Design

## Overview
A production-ready, declarative CRUD system for Laravel with zero boilerplate. Services only define configuration - all CRUD operations are automatic.

## Core Principles
1. **Declarative over Imperative**: Configuration, not code
2. **Convention over Configuration**: Sensible defaults everywhere
3. **Separation of Concerns**: Each layer has one responsibility
4. **DRY**: Write once, reuse everywhere
5. **Type Safety**: Leverage PHP 8.2+ types and enums

---

## Service Example (Your Vision)

```php
<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Contracts\Crud\CrudServiceInterface;
use App\Models\User;
use App\Services\Users\Hooks\HashPasswordHook;
use App\Services\Users\Hooks\SendWelcomeEmailHook;
use App\Services\Crud\CrudService;
use Illuminate\Database\Eloquent\Builder;

/**
 * User CRUD service - zero boilerplate!
 */
class UserCrudService extends CrudService implements CrudServiceInterface
{
    /** Define the model */
    protected function model(): string
    {
        return User::class;
    }

    /** Customize the base query (eager loading, scopes, etc.) */
    protected function query(): Builder
    {
        return User::query()->with(['profile', 'roles', 'permissions']);
    }

    /** Declare hooks - that's it! */
    protected function hooks(): array
    {
        return [
            'store.before' => [HashPasswordHook::class],
            'store.after'  => [SendWelcomeEmailHook::class],
            'update.before' => [HashPasswordHook::class],
            'delete.before' => [CheckUserDependenciesHook::class],
        ];
    }
}
```

**Controller is equally simple:**

```php
<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Users\UserCrudService;
use App\Http\Controllers\Api\CrudController;

class UserController extends CrudController
{
    public function __construct(UserCrudService $service)
    {
        $this->service = $service;
    }
}
```

---

## Complete File Structure

```
app/
├── Actions/                          # Single-purpose action classes
│   └── Users/
│       ├── CreateUserAction.php
│       └── UpdateUserProfileAction.php
├── Contracts/                        # Interfaces
│   ├── Crud/
│   │   ├── CrudServiceInterface.php
│   │   ├── CrudHookInterface.php
│   │   └── ConditionalCrudHookInterface.php
│   ├── Query/
│   │   ├── FilterInterface.php
│   │   └── QueryBuilderInterface.php
│   └── Repository/
│       └── RepositoryInterface.php
├── DTOs/                             # Data Transfer Objects
│   ├── BaseDTO.php
│   └── Users/
│       ├── CreateUserData.php
│       └── UpdateUserData.php
├── Enums/                            # Enums for type safety
│   ├── Crud/
│   │   ├── CrudAction.php           # index, show, store, update, delete
│   │   └── CrudPhase.php            # before, after
│   └── Query/
│       └── FilterOperator.php       # eq, ne, gt, lt, like, in, between, etc.
├── Exceptions/                       # Custom exceptions
│   ├── Crud/
│   │   ├── CrudException.php
│   │   └── HookException.php
│   └── Query/
│       └── FilterException.php
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       ├── CrudController.php   # Base controller
│   │       └── V1/
│   │           └── UserController.php
│   ├── Requests/
│   │   └── Api/
│   │       └── V1/
│   │           └── Users/
│   │               ├── StoreUserRequest.php
│   │               └── UpdateUserRequest.php
│   └── Resources/
│       └── V1/
│           ├── UserResource.php
│           └── UserCollection.php
├── Models/
│   ├── Concerns/                     # Reusable model traits
│   │   ├── HasColumns.php           # Column metadata
│   │   ├── HasCrudModel.php         # Mark as CRUD-enabled
│   │   ├── HasFilterable.php        # Filterable fields config
│   │   ├── HasSortable.php          # Sortable fields config
│   │   ├── HasRelationships.php     # Relationship metadata
│   │   └── HasCaching.php           # Cache strategy
│   └── User.php
├── Observers/                        # Eloquent observers
│   └── UserObserver.php
├── Policies/                         # Authorization policies
│   └── UserPolicy.php
├── Providers/
│   └── CrudServiceProvider.php      # Bind contracts, register services
├── Repositories/                     # Repository pattern (optional)
│   ├── BaseRepository.php
│   └── UserRepository.php
├── Services/
│   ├── Crud/
│   │   ├── CrudService.php          # Base CRUD service (the engine!)
│   │   └── Traits/
│   │       └── ResolvesHooks.php    # Hook resolution logic
│   ├── Query/
│   │   ├── QueryBuilder.php         # Custom query builder
│   │   ├── FilterManager.php        # Manages filter resolution
│   │   └── Filters/                 # Generic filter implementations
│   │       ├── ExactMatchFilter.php
│   │       ├── LikeFilter.php
│   │       ├── InFilter.php
│   │       ├── BetweenFilter.php
│   │       ├── DateRangeFilter.php
│   │       ├── GreaterThanFilter.php
│   │       └── LessThanFilter.php
│   └── Users/
│       ├── UserCrudService.php
│       └── Hooks/                   # User-specific hooks
│           ├── HashPasswordHook.php
│           ├── SendWelcomeEmailHook.php
│           └── CheckUserDependenciesHook.php
└── Traits/
    └── CrudTrait.php                 # Core CRUD operations
```

---

## Architecture Layers

### 1. Controllers (`app/Http/Controllers/Api/`)
**Responsibility**: HTTP handling only
- Receive requests
- Validate via FormRequests or DTOs
- Delegate to services
- Return standardized JSON responses

**Example:**
```php
class UserController extends CrudController
{
    // Just inject the service - that's it!
    public function __construct(UserCrudService $service)
    {
        $this->service = $service;
    }
    
    // All CRUD methods inherited from CrudController
    // index(), show($id), store(Request), update($id, Request), destroy($id)
}
```

### 2. Services (`app/Services/`)
**Responsibility**: Business logic orchestration
- Define model and query
- Declare hooks
- Base CrudService handles all CRUD operations automatically

**Hook System:**
```php
protected function hooks(): array
{
    return [
        'index.before' => [AuthorizeIndexHook::class],
        'index.after'  => [LogViewHook::class],
        
        'store.before' => [ValidateBusinessRulesHook::class, HashPasswordHook::class],
        'store.after'  => [SendWelcomeEmailHook::class, LogCreationHook::class],
        
        'update.before' => [CheckOwnershipHook::class],
        'update.after'  => [InvalidateCacheHook::class],
        
        'delete.before' => [CheckDependenciesHook::class],
        'delete.after'  => [CleanupRelatedDataHook::class],
    ];
}
```

### 3. Hooks (`app/Services/{Entity}/Hooks/`)
**Responsibility**: Single-purpose logic units
- Implement `CrudHookInterface`
- Receive model/data
- Perform one specific task
- Reusable across services

**Example:**
```php
class HashPasswordHook implements CrudHookInterface
{
    public function handle(Model $model, array $data, CrudPhase $phase): void
    {
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
    }
}
```

### 4. Models (`app/Models/`)
**Responsibility**: Data representation + metadata via Concerns

**Example:**
```php
class User extends Model
{
    use HasFactory, Notifiable;
    use HasFilterable, HasSortable, HasRelationships;
    
    public static function getFilterableFields(): array
    {
        return [
            'name' => [ExactMatchFilter::class, LikeFilter::class],
            'email' => [ExactMatchFilter::class],
            'created_at' => [DateRangeFilter::class, BetweenFilter::class],
            'role_id' => [InFilter::class, ExactMatchFilter::class],
        ];
    }
    
    public static function getSortableFields(): array
    {
        return ['name', 'email', 'created_at', 'updated_at'];
    }
    
    public static function getAllowedIncludes(): array
    {
        return ['profile', 'roles', 'permissions'];
    }
}
```

### 5. Query System (`app/Services/Query/`)
**Responsibility**: Dynamic query building

**Flow:**
1. Controller receives request with query params
2. Service calls `QueryBuilder` with params
3. QueryBuilder resolves filters from model's `getFilterableFields()`
4. Applies filters, sorts, includes automatically
5. Returns Eloquent Builder

**Usage:**
```php
// Automatic in base CrudService
$result = $this->queryBuilder->apply($this->query(), $params)->paginate(15);
```

---

## Enums

### CrudAction
```php
enum CrudAction: string
{
    case INDEX = 'index';
    case SHOW = 'show';
    case STORE = 'store';
    case UPDATE = 'update';
    case DELETE = 'delete';
}
```

### CrudPhase
```php
enum CrudPhase: string
{
    case BEFORE = 'before';
    case AFTER = 'after';
}
```

### FilterOperator
```php
enum FilterOperator: string
{
    case EQUAL = 'eq';
    case NOT_EQUAL = 'ne';
    case GREATER_THAN = 'gt';
    case LESS_THAN = 'lt';
    case LIKE = 'like';
    case IN = 'in';
    case BETWEEN = 'between';
    case IS_NULL = 'null';
    case IS_NOT_NULL = 'not_null';
}
```

---

## Contracts (Interfaces)

### CrudServiceInterface
```php
interface CrudServiceInterface
{
    public function index(array $params = []): LengthAwarePaginator;
    public function show(int|string $id): Model;
    public function store(array $data): Model;
    public function update(int|string $id, array $data): Model;
    public function delete(int|string $id): bool;
}
```

### CrudHookInterface
```php
interface CrudHookInterface
{
    public function handle(Model|null $model, array $data, CrudPhase $phase): void;
}
```

### ConditionalCrudHookInterface
```php
interface ConditionalCrudHookInterface extends CrudHookInterface
{
    public function shouldRun(Model|null $model, array $data, CrudPhase $phase): bool;
}
```

---

## Implementation Phases

### Phase 1: Foundation
1. Create Enums (CrudAction, CrudPhase, FilterOperator)
2. Create Contracts (interfaces)
3. Create base Exceptions

### Phase 2: Query System
4. Create FilterInterface and concrete filters
5. Create FilterManager
6. Create QueryBuilder
7. Create Model Concerns (HasFilterable, HasSortable, etc.)

### Phase 3: Core CRUD
8. Create CrudTrait (core CRUD operations)
9. Create base CrudService with hook resolution
10. Create base CrudController

### Phase 4: Example Implementation
11. Update User model with concerns
12. Create UserCrudService
13. Create User hooks
14. Create UserController
15. Create DTOs
16. Update routes

### Phase 5: Testing
17. Create feature tests
18. Create unit tests for hooks
19. Create integration tests

---

## Installation Commands

```bash
# Required packages
composer require spatie/laravel-query-builder
composer require spatie/laravel-data

# Optional but recommended
composer require spatie/laravel-permission
composer require spatie/laravel-activitylog
```

---

## Next Steps

Ready to implement! Start with Phase 1.

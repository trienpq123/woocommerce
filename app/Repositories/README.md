# Repository Pattern Implementation Guide

## Overview

This document outlines the best practices for using and extending the repository pattern implementation in this Laravel application. The repository pattern provides a clean abstraction layer between your controllers and models, making your codebase more maintainable, testable, and extensible.

## Benefits

- **Separation of Concerns**: Isolates data access logic from business logic
- **Code Reusability**: Common query operations are defined once and reused throughout the application
- **Maintainability**: Changes to data access only need to be made in one place
- **Testability**: Repositories can be easily mocked for unit testing
- **Caching**: Built-in caching mechanism for improved performance

## Structure

### BaseRepository

The `BaseRepository` class provides a foundation with common CRUD operations and features:

- Basic CRUD operations (create, read, update, delete)
- Pagination support
- Eager loading relationships
- Caching mechanism
- Transaction support
- Query scopes and filters

### Model-Specific Repositories

Each model should have its own repository that extends the `BaseRepository` class. For example, see `UserRepository.php`.

## How to Create a New Repository

1. Create a new class that extends `BaseRepository`
2. Implement the `model()` method to return the fully qualified class name of your model
3. Add model-specific methods as needed

Example:

```php
<?php

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

class ProductRepository extends BaseRepository
{
    /**
     * Specify Product model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return Product::class;
    }
    
    /**
     * Find products by category ID.
     *
     * @param int $categoryId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function findByCategory(int $categoryId)
    {
        return $this->findAllByField('category_id', $categoryId);
    }
    
    // Add more product-specific methods here
}
```

## Using Repositories in Controllers

Inject repositories into your controllers using dependency injection:

```php
<?php

namespace App\Http\Controllers;

use App\Repositories\UserRepository;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected $userRepository;
    
    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }
    
    public function index()
    {
        $users = $this->userRepository->paginate(15);
        return view('users.index', compact('users'));
    }
    
    public function show($id)
    {
        $user = $this->userRepository->findById($id, ['*'], ['posts']);
        return view('users.show', compact('user'));
    }
}
```

## Caching

The repository pattern includes built-in caching support:

```php
// Enable caching for a single query
$users = $userRepository->withCache()->all();

// Set custom cache lifetime (in minutes)
$users = $userRepository->withCache()->setCacheLifetime(30)->all();

// Disable caching for a single query
$users = $userRepository->withoutCache()->all();
```

## Transactions

For operations that require multiple database changes, use transactions:

```php
$result = $userRepository->transaction(function () use ($userRepository, $userData, $profileData) {
    $user = $userRepository->create($userData);
    $profile = $user->profile()->create($profileData);
    
    return ['user' => $user, 'profile' => $profile];
});
```

## Best Practices

1. **Keep repositories focused**: Each repository should handle operations for a single model
2. **Use type hints**: Always use proper return type hints for better IDE support and code clarity
3. **Extend, don't modify**: Create new methods in model-specific repositories instead of modifying the base repository
4. **Use caching wisely**: Enable caching for frequently accessed, rarely changed data
5. **Document your methods**: Add proper PHPDoc comments to all repository methods
6. **Use transactions**: Wrap related operations in transactions to ensure data integrity
7. **Consider query optimization**: Use select(), with(), and other query optimization techniques

## Advanced Usage

### Custom Query Scopes

For complex queries, you can create custom query scopes in your model-specific repositories:

```php
public function getPopularProducts(int $limit = 10)
{
    return $this->model->withCount('orders')
        ->orderBy('orders_count', 'desc')
        ->limit($limit)
        ->get();
}
```

### Repository Composition

For operations that involve multiple repositories, inject them into each other:

```php
class OrderRepository extends BaseRepository
{
    protected $productRepository;
    
    public function __construct(ProductRepository $productRepository)
    {
        parent::__construct();
        $this->productRepository = $productRepository;
    }
    
    // Repository methods that use both repositories
}
```

## Conclusion

Following these repository pattern best practices will help maintain a clean, maintainable, and extensible codebase. The pattern provides a solid foundation for your data access layer while allowing for customization and extension as your application grows.
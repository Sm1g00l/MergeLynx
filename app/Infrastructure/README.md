# Infrastructure Layer

The Infrastructure layer contains concrete implementations that interact with external systems, such as databases, queues, file systems, etc.

**CRITICAL**: All documentation and code in this project MUST be written in English. Never mix Portuguese or any other language with English in the same file.

## Responsibilities

- Implement contracts defined in the Application layer
- Manage connections to external systems
- Translate between domain and specific technologies
- Isolate technical details from core business logic

## Structure

### Drivers/

Database driver implementations for accessing external databases.

#### DatabaseDriver Interface

Contract defining read operations on databases:

- **Read-only**: Only SELECT queries are allowed
- **PDO-based**: Uses native PHP PDO for portability
- **Normalized output**: Returns normalized associative arrays
- **Prepared statements**: Mandatory support for parameterized queries

**Methods:**

- `query(string $query, array $params = []): array` - Execute SELECT and return results
- `testConnection(): bool` - Test if connection is active
- `getDatabaseName(): string` - Return the name of the connected database

#### PostgresDatabaseDriver

Concrete implementation for PostgreSQL.

**Features:**

- Connection via native PDO (does not use Laravel DB facade)
- Strict validation: rejects any query that is not SELECT
- Protection against SQL injection via prepared statements
- Detection of dangerous keywords (INSERT, UPDATE, DELETE, DROP, etc.)
- Deterministic behavior

**Usage:**

```php
use App\Infrastructure\Drivers\PostgresDatabaseDriver;

$driver = new PostgresDatabaseDriver(
    host: 'localhost',
    port: 5432,
    database: 'mydb',
    username: 'user',
    password: 'pass'
);

// Simple query
$results = $driver->query('SELECT * FROM users WHERE active = :active', [
    'active' => true
]);

// Test connection
if ($driver->testConnection()) {
    echo "Connected to database: " . $driver->getDatabaseName();
}
```

## Design Principles

1. **Security First**: Read-only, no side-effects
2. **Explicit over Implicit**: Clear validations, descriptive errors
3. **Framework-Agnostic**: Does not depend on Laravel components
4. **Testability**: Every implementation has automated tests

## Extensibility

To add support for new databases:

1. Implement the `DatabaseDriver` interface
2. Ensure read-only enforcement
3. Use prepared statements
4. Add complete unit tests
5. Document driver-specific behaviors

## Tests

All drivers must have:

- ✅ Connection tests
- ✅ Valid query execution tests
- ✅ Invalid query rejection tests
- ✅ Security tests (SQL injection, write operations)
- ✅ Determinism tests
- ✅ Prepared statements tests

Run the tests:

```bash
lando php artisan test --filter=Infrastructure
```

## Next Steps (Outside MVP)

- MySQLDatabaseDriver
- SQLiteDatabaseDriver
- Connection pooling support
- Configurable retry logic
- Performance metrics

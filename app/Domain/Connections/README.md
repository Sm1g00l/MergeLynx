# Connections Domain

## Responsibility

This module defines **database connection abstractions** at the domain level.

It defines:
- Connection configuration structures
- Driver type enumerations
- Connection metadata

## Constraints

- Pure domain logic only
- No framework dependencies
- No actual database connections
- No credentials storage
- Immutable value objects

---

## Implemented Components

### ConnectionConfig

Immutable value object representing database connection configuration.

**Properties:**
- `driver` - Database driver type (DriverType enum)
- `host` - Database host address
- `port` - Database port number
- `database` - Database name
- `connectionName` - Logical name for this connection (optional)

**Features:**
- Readonly/immutable
- Strongly typed
- No credentials (security by design)
- Validation on construction

**Example:**
```php
$config = new ConnectionConfig(
    driver: DriverType::PostgreSQL,
    host: 'localhost',
    port: 5432,
    database: 'mydb',
    connectionName: 'primary'
);
```

---

### DriverType

Enumeration of supported database driver types.

**Values:**
- `PostgreSQL` - PostgreSQL databases
- (Future: MySQL, SQLite, etc.)

**Features:**
- Type-safe driver selection
- Extensible for new drivers
- Clear driver identification

---

## Design Principles

1. **Security First**: No credentials in domain objects
2. **Immutability**: All connection configs are readonly
3. **Explicit Types**: Enums over strings for driver types
4. **Validation**: Invalid configurations rejected at construction

---

## Testing

All connection components are fully tested.

Run tests:
```bash
lando php artisan test --filter=Connections
```

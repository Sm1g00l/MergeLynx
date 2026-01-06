# Application Layer

## Responsibility

This layer contains **application logic** that orchestrates domain operations and coordinates infrastructure concerns.

It defines:
- Use case implementations
- Application-level DTOs (Data Transfer Objects)
- Service contracts and interfaces
- Application flow orchestration

## Constraints

- No database or infrastructure logic (delegate to Infrastructure layer)
- No HTTP concerns (handled by Http layer)
- Can depend on Domain layer
- Should not contain business rules (those belong in Domain)

## Key Concepts

- **UseCase**: Contract for all application use cases
- **ValidateDatasetsUseCase**: Orchestrates dataset validation
- **DTOs**: Transfer objects for passing data between layers

## Architecture

The Application layer sits between the Http/CLI layer and the Domain layer:

```
Http/CLI → Application → Domain
              ↓
         Infrastructure
```

Application layer responsibilities:
- Receive input from presentation layer
- Validate application-level concerns
- Orchestrate domain operations
- Coordinate with infrastructure (repositories, external services)
- Return results to presentation layer

---

## Directory Structure

### Contracts/

Application-level interfaces and contracts.

**Contains:**
- `UseCase` - Generic interface for all use cases

See [Contracts/README.md](Contracts/README.md) for details.

---

### DTOs/

Data Transfer Objects for passing data between layers.

**Contains:**
- `ValidationRequestDTO` - Request data for validation operations

See [DTOs/README.md](DTOs/README.md) for details.

---

### UseCases/

Use case implementations that orchestrate domain logic.

**Contains:**
- `ValidateDatasetsUseCase` - Orchestrates dataset validation

See [UseCases/README.md](UseCases/README.md) for details.

---

## Implemented Components

### UseCase Interface

```php
interface UseCase
{
    public function execute(mixed ...$args): mixed;
}
```

Generic contract for all application use cases. Flexible signature allows each use case to define its own inputs and outputs.

---

### ValidationRequestDTO

Immutable DTO for validation requests containing:
- Source connection configuration
- Target connection configuration  
- Dataset definition (primary keys, column mappings, tables/queries)
- Connection credentials

**Features:**
- Strict validation on construction
- Factory methods for creation from arrays
- Conversion methods to domain objects
- Credential extraction

---

### ValidateDatasetsUseCase

Orchestrates validation of two datasets using validation rules.

**Responsibilities:**
- Apply validation rules to datasets
- Aggregate results from multiple rules
- Return consolidated ComparisonResult

**Features:**
- Immutable (readonly)
- Fluent API for adding rules
- Deterministic execution
- No I/O operations

---

## Testing

All application components are fully tested:
- `tests/Unit/Application/Contracts/`
- `tests/Unit/Application/DTOs/`
- `tests/Unit/Application/UseCases/`

Run application tests:
```bash
lando php artisan test --filter=Application
```

---

## Design Principles

1. **Orchestration, not implementation**: Application layer coordinates, domain layer executes
2. **Framework independence**: Core application logic doesn't depend on Laravel
3. **Immutability**: DTOs and use cases prefer immutable designs
4. **Explicit contracts**: All interfaces clearly define expectations
5. **Type safety**: Strict types throughout


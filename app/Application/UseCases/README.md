# UseCases

## Responsibility

This directory contains **use case implementations** that orchestrate domain logic and coordinate application workflows.

Use cases represent the business operations that the system can perform. They are the entry points to the application layer and define what the system can do.

## Characteristics

- Each use case has a single, well-defined responsibility
- Use cases orchestrate domain objects and services
- No direct database access (delegated to infrastructure layer)
- No HTTP concerns (handled by Http layer)
- Testable with pure unit tests (no framework dependencies)

## Current Use Cases

### ValidateDatasetsUseCase

Orchestrates the validation of two datasets by applying validation rules.

**Purpose**: 
- Receive preloaded datasets
- Apply validation rules sequentially
- Aggregate results into a single ComparisonResult

**Constraints**:
- Data is assumed preloaded (no I/O operations)
- Rules are applied independently
- Results are aggregated using union semantics
- No persistence logic

## Design Patterns

Use cases in this system follow these patterns:
- **Immutability**: Use cases are readonly and return new instances when modified
- **Composition**: Rules and dependencies can be added via fluent methods
- **Single Responsibility**: Each use case does one thing well
- **Dependency Injection**: Dependencies are constructor-injected

## Testing

All use cases must have comprehensive unit tests covering:
- Happy path scenarios
- Edge cases (empty inputs, large datasets)
- Error conditions
- Deterministic behavior
- Immutability guarantees

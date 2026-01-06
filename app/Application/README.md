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

# Contracts

## Responsibility

This directory contains **application-level interfaces and contracts** that define behavior expectations for application components.

Contracts in this layer:
- Define application service interfaces
- Establish use case contracts
- Provide abstractions for application-level concerns
- Enable dependency inversion at the application layer

## Characteristics

- No implementation code
- Framework-agnostic
- Focused on application-level abstractions
- Clear method signatures with type hints
- Well-documented with PHPDoc

## Current Contracts

### UseCase

Generic interface for all use cases in the system.

**Purpose**: Establish a common contract for use case implementations

**Design Decision**: 
The `execute()` method signature is intentionally flexible (`mixed` return type) to allow different use cases to define their own input/output contracts. This avoids forcing all use cases into a rigid structure.

## Difference from Domain Contracts

**Application Contracts** (this directory):
- Define application orchestration concerns
- May reference infrastructure abstractions
- Focused on use case patterns
- Example: UseCase interface

**Domain Contracts** (Domain layer):
- Define pure business rules
- No infrastructure references
- Focused on domain behavior
- Example: ValidationRule interface

## Design Principles

1. **Interface Segregation**: Keep interfaces small and focused
2. **Dependency Inversion**: Depend on abstractions, not concretions
3. **Explicit over Implicit**: Clear method names and signatures
4. **Documentation**: Every contract must explain its purpose

## Future Contracts

As the system evolves, contracts may be added for:
- DatasetLoader (infrastructure abstraction)
- ReportStorage (persistence abstraction)
- ValidationJobDispatcher (queue abstraction)

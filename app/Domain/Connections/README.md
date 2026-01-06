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

## Key Concepts

- **ConnectionConfig**: Immutable configuration for a database connection
- **DriverType**: Enumeration of supported database types
- **ConnectionMetadata**: Descriptive information about a connection

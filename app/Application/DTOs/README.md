# DTOs (Data Transfer Objects)

## Responsibility

This directory contains **Data Transfer Objects** used to transfer data between application layers.

DTOs are simple data structures that:
- Carry data across boundaries (HTTP → Application → Domain)
- Enforce structure and typing
- Provide validation at the application layer
- Decouple external representations from internal domain models

## Characteristics

- Immutable by design (readonly properties)
- No business logic
- Simple validation rules (format, presence)
- Framework-agnostic when possible
- Easy to serialize/deserialize

## When to Use DTOs

Use DTOs when:
- Receiving data from HTTP requests
- Passing complex data to use cases
- Returning structured responses from use cases
- Decoupling API contracts from domain models

Do NOT use DTOs when:
- Simple primitives are sufficient
- Working within a single layer
- Performance is critical (avoid unnecessary object creation)

## Design Guidelines

1. **Keep them simple**: DTOs should be dumb data containers
2. **Validate early**: Perform basic validation in DTOs
3. **Immutable**: Use readonly properties
4. **Named constructors**: Provide factory methods for common scenarios
5. **Type safety**: Use strict types and avoid mixed/array when possible

## Future DTOs

As the application grows, DTOs will be added for:
- ValidationRequest
- ValidationResponse
- ConnectionCredentials
- DatasetConfiguration
- ReportSummary

# Reports Domain

## Responsibility

This module handles **report generation and structuring** for validation results.

It defines:
- Report models and structures
- Serialization contracts
- Report metadata

## Constraints

- Pure domain logic only
- No framework dependencies
- Immutable report structures
- Deterministic output required

## Key Concepts

- **ValidationReport**: Immutable snapshot of validation results
- **ReportMetadata**: Contextual information about the validation
- **ReportSerializer**: Contract for serializing reports to various formats

# Validation Domain

## Responsibility

This module contains **validation rules** that define how data integrity is verified between two datasets.

It defines:
- Validation rule contracts
- Concrete validation implementations
- Validation result structures

## Constraints

- Pure domain logic only
- No framework dependencies
- No database access
- Deterministic behavior required

## Key Concepts

- **ValidationRule**: Interface for all validation rules
- **MissingRecords**: Identifies records present in source but missing in target
- **ExtraRecords**: Identifies records present in target but not in source
- **ValueMismatches**: Identifies records with differing values
- **AggregateMismatches**: Verifies aggregated metrics (count, sum, min, max)

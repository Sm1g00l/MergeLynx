# Comparison Domain

## Responsibility

This module is responsible for the **comparison logic** between two datasets.

It defines:
- How datasets are compared
- Comparison result structures
- Dataset definitions and metadata

## Constraints

- Pure domain logic only
- No framework dependencies
- No database access
- No external I/O operations

---

## Implemented Components

### ComparisonResult

Immutable value object holding comparison results.

**Properties:**
- `missingRecords` - Records present in source but not in target
- `extraRecords` - Records present in target but not in source
- `mismatchedRecords` - Records with different values
- `aggregateMismatches` - Aggregate discrepancies (count, sum, etc.)

**Methods:**
- `hasDiscrepancies(): bool` - Check if any discrepancies exist
- `getTotalDiscrepancies(): int` - Count all discrepancies
- `perfect(): self` - Factory for perfect match result

**Features:**
- Readonly/immutable
- Strongly typed
- Clear semantics

---

### DatasetDefinition

Value object defining a dataset to be compared.

**Properties:**
- `datasetName` - Logical name of the dataset
- `primaryKey` - Array of primary key columns
- `columnMappings` - Map of source to target columns
- `sourceTable` / `targetTable` - Table names (optional)
- `sourceQuery` / `targetQuery` - Custom queries (optional)

**Validation:**
- At least one primary key required
- Column mappings must not be empty
- Either tables or queries must be provided

**Features:**
- Supports composite primary keys
- Flexible querying (table or custom query)
- Explicit column mapping

---

## Design Principles

1. **Immutability**: All comparison objects are readonly
2. **Explicitness**: No implicit assumptions or transformations
3. **Type Safety**: Strict typing throughout
4. **Pure Domain**: No infrastructure concerns

---

## Testing

All comparison components are fully tested:
- `tests/Unit/Domain/Comparison/`

Run tests:
```bash
lando php artisan test --filter=Comparison
```

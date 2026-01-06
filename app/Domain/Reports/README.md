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

---

## Implemented Components

### ValidationReport

Immutable domain model representing a complete validation report.

**Properties:**
- `id` - Unique identifier for tracking
- `sourceDataset` - Source dataset definition
- `targetDataset` - Target dataset definition
- `result` - ComparisonResult with discrepancies
- `executedAt` - ISO 8601 timestamp
- `metadata` - Extensible metadata array

**Methods:**
- `passed(): bool` - Check if validation passed (no discrepancies)
- `failed(): bool` - Check if validation failed (has discrepancies)
- `getTotalDiscrepancies(): int` - Count all discrepancies
- `create()` - Factory method with automatic timestamp

**Features:**
- Readonly/immutable
- Deterministic
- Complete audit trail

**Example:**
```php
$report = ValidationReport::create(
    id: 'validation-123',
    sourceDataset: $sourceDataset,
    targetDataset: $targetDataset,
    result: $comparisonResult,
    metadata: ['environment' => 'production']
);

if ($report->failed()) {
    echo "Found {$report->getTotalDiscrepancies()} discrepancies";
}
```

---

### ReportSerializer

Service for serializing ValidationReport to JSON.

**Methods:**
- `toJson(ValidationReport $report, bool $prettyPrint = false): string` - Serialize to JSON
- `toArray(ValidationReport $report): array` - Convert to array structure

**Features:**
- Deterministic JSON output (stable key ordering)
- Pretty printing support
- Human-readable structure
- Machine-friendly format
- Unicode support
- Proper escaping

**JSON Structure:**
```json
{
  "id": "validation-123",
  "executed_at": "2026-01-06T10:30:00Z",
  "metadata": {},
  "source": {
    "name": "users",
    "primary_key": ["id"],
    "column_mappings": {}
  },
  "target": { },
  "result": {
    "missing_records": {},
    "extra_records": {},
    "mismatched_records": {},
    "aggregate_mismatches": {}
  },
  "summary": {
    "passed": false,
    "total_discrepancies": 5,
    "missing_count": 2,
    "extra_count": 1,
    "mismatched_count": 2,
    "aggregate_mismatches_count": 0
  }
}
```

---

## Design Principles

1. **Immutability**: Reports are immutable snapshots
2. **Determinism**: Same input always produces same output
3. **Audit Trail**: Complete record of validation
4. **Human + Machine Readable**: Structured for both audiences

---

## Testing

All report components are fully tested:
- `tests/Unit/Domain/Reports/`

Run tests:
```bash
lando php artisan test --filter=Reports
```

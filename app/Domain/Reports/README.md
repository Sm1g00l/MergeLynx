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
- **ReportSerializer**: JSON serializer for validation reports
- **Report Structure**: Consistent, human-readable, machine-friendly format

## Implemented Components

### ValidationReport (Phase 5.1 — Task 5.1)

Immutable domain model representing a complete validation report.

**Features**:
- Unique identifier for tracking
- Source and target dataset definitions
- Complete comparison results
- Execution timestamp (ISO 8601)
- Extensible metadata
- Status checks (passed/failed)
- Discrepancy counts

**Usage**:
```php
$report = ValidationReport::create(
    id: 'validation-123',
    sourceDataset: $sourceDataset,
    targetDataset: $targetDataset,
    result: $comparisonResult,
    metadata: ['environment' => 'production'],
);

if ($report->failed()) {
    echo "Found {$report->getTotalDiscrepancies()} discrepancies";
}
```

### ReportSerializer (Phase 5.2 — Task 5.2)

Serializes ValidationReport objects to JSON format.

**Features**:
- Stable key ordering for determinism
- Human-readable pretty print mode
- Compact mode for storage/APIs
- UTF-8 support (unescaped Unicode)
- Unescaped slashes for URLs
- Summary statistics
- Complete data preservation

**Output Structure**:
```json
{
  "id": "validation-123",
  "executed_at": "2026-01-06T12:00:00+00:00",
  "status": "passed|failed",
  "metadata": {},
  "source_dataset": {...},
  "target_dataset": {...},
  "results": {
    "missing_records": {},
    "extra_records": {},
    "mismatched_records": {},
    "aggregate_mismatches": {}
  },
  "summary": {
    "total_discrepancies": 0,
    "missing_records": 0,
    "extra_records": 0,
    "mismatched_records": 0,
    "aggregate_mismatches": 0
  }
}
```

**Usage**:
```php
$serializer = new ReportSerializer();

// Pretty format for humans
$json = $serializer->toJson($report, prettyPrint: true);

// Compact format for APIs
$json = $serializer->toJson($report, prettyPrint: false);

// Array format for processing
$array = $serializer->toArray($report);
```

## Philosophy

Reports are **write-only immutable snapshots**.

Key principles:
- No silent transformations
- No data loss during serialization
- Deterministic output for identical inputs
- Self-documenting JSON structure
- Complete audit trail

## Testing

All components have comprehensive unit tests:
- `ValidationReportTest`: 9 tests covering construction, state queries, factory methods
- `ReportSerializerTest`: 12 tests covering serialization, formatting, edge cases

Run tests:
```bash
lando php artisan test --filter=Reports
```

## Usage Example

See [/Docs/examples/validation-report-usage.php](/Docs/examples/validation-report-usage.php) for a complete executable example demonstrating:
- Dataset definition
- Comparison result creation
- Report generation
- JSON serialization
- Status checking

**Note**: Examples are kept outside the Clean Architecture structure in `/Docs/examples` as they are documentation artifacts, not application code.

## Next Steps

Phase 6 will connect these reports to HTTP endpoints:
- POST /api/v1/validations → Create validation
- GET /api/v1/validations/{id} → Retrieve report

Phase 7 will add async job processing:
- Queue validation jobs
- Store reports in database
- Background execution

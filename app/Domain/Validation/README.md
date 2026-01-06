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

---

## Implemented Components

### ValidationRule

Interface defining the contract for all validation rules.

**Method:**
- `validate(array $sourceDataset, array $targetDataset): ComparisonResult`

**Contract:**
- Accept two datasets (arrays keyed by primary key)
- Return ComparisonResult with discrepancies found
- Must be deterministic (same input = same output)
- No side effects

**Design:**
- Strategy pattern for validation logic
- Composable rules
- Clear separation of concerns

---

### MissingRecordsRule

Concrete validation rule that identifies records present in source but missing in target.

**Behavior:**
- Compares primary keys between datasets
- Reports records in source not found in target
- Ignores extra records (different rule)
- Ignores value differences (different rule)

**Example:**
```php
$rule = new MissingRecordsRule();

$source = [
    1 => ['id' => 1, 'name' => 'Alice'],
    2 => ['id' => 2, 'name' => 'Bob'],
];

$target = [
    1 => ['id' => 1, 'name' => 'Alice'],
    // Missing record 2
];

$result = $rule->validate($source, $target);
// $result->missingRecords will contain record 2
```

**Features:**
- Deterministic
- Works with any key type (int, string, composite)
- Performance optimized for large datasets
- Well-tested with edge cases

---

## Rule Design Principles

1. **Single Responsibility**: Each rule checks one thing
2. **Composability**: Rules can be combined
3. **Determinism**: Same input always produces same output
4. **Performance**: Efficient for large datasets
5. **Clarity**: Rule purpose is obvious from name

---

## Future Rules (Not Yet Implemented)

- `ExtraRecordsRule` - Records in target but not in source
- `ValueMismatchRule` - Records with different values
- `AggregateMismatchRule` - Count, sum, min, max discrepancies
- `SchemaValidationRule` - Column type and structure checks
- `NullabilityRule` - Null value consistency checks

---

## Testing

All validation components are fully tested:
- `tests/Unit/Domain/Validation/`

Run tests:
```bash
lando php artisan test --filter=Validation
```

**Test Coverage:**
- Perfect matches
- Single and multiple missing records
- Empty datasets
- Large datasets (performance)
- Edge cases (string keys, composite keys)
- Determinism verification

# ADR 0001: Prioritize Validation Engine Over Migration Tooling

- Status: Accepted
- Date: 2026-03-04
- Deciders: MergeLynx maintainers
- Technical Story: Define the core product boundary and architecture direction.

## Context

Database modernization projects frequently fail at trust boundaries: teams need
deterministic evidence that source and target data are equivalent before cutover.

Many systems solve this by embedding validation inside migration pipelines.
That approach usually mixes concerns:

- migration side effects
- transformation logic
- post-run verification

MergeLynx is intended as a portfolio-grade backend system focused on integrity
verification with strong architectural boundaries (Clean Architecture).

## Decision

MergeLynx will prioritize a **validation and audit engine** as its primary scope,
not a migration executor and not an ETL platform.

Concretely:

- compare source and target datasets via explicit mappings and rules
- produce deterministic, reproducible, JSON-first reports
- run heavy validations asynchronously through background jobs
- keep external database interactions read-only by default
- avoid automatic corrective writes

## Rationale

This decision reinforces core engineering goals:

1. Deterministic trust signal
Validation reports become auditable artifacts for engineering and compliance.

2. Clear separation of concerns
Migration/orchestration can evolve independently while MergeLynx remains focused
on verification quality.

3. Safer operations
Read-only access and no auto-fix behavior reduce operational risk.

4. Architecture quality
Domain logic stays pure, testable, and independent from infrastructure concerns.

## Consequences

### Positive

- Strong product positioning for migration assurance use cases
- Better testability and reproducibility of outcomes
- Lower blast radius in production-like environments
- Cleaner extension path for additional validation rules and report formats

### Negative

- MergeLynx will not directly perform end-to-end migration workflows
- Users still need external tooling for data movement and transformation
- Some users may expect auto-remediation features that are out of scope

## Scope Boundaries

In scope:

- dataset comparison and discrepancy detection
- validation rule execution and report generation
- asynchronous validation execution with idempotent behavior
- API surface for triggering and retrieving validation outcomes

Out of scope (for current roadmap):

- bidirectional synchronization
- automatic data correction
- ETL orchestration pipelines
- business-semantic inference from column names

## Alternatives Considered

1. Build migration + validation in one engine
- Rejected due to high coupling, larger failure surface, and weaker audit clarity.

2. Build ETL-first with optional validation
- Rejected because verification quality becomes secondary to transport concerns.

3. Build UI-first workflow product
- Rejected for MVP because backend validation integrity is the primary signal.

## Follow-up Actions

- Keep OpenAPI specification aligned with implemented validation endpoints.
- Extend validation rules with explicit contracts and deterministic tests.
- Add ADRs for report storage strategy and multi-driver expansion decisions.

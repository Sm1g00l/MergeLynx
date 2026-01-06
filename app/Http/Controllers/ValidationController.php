<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\DTOs\ValidationRequestDTO;
use App\Application\UseCases\ValidateDatasetsUseCase;
use App\Domain\Reports\ReportSerializer;
use App\Domain\Reports\ValidationReport;
use App\Infrastructure\Factories\DriverFactory;
use App\Infrastructure\Services\DatasetLoader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * ValidationController
 * 
 * HTTP layer adapter for dataset validation.
 * 
 * Responsibilities:
 * - Accept HTTP requests
 * - Transform request data into DTOs
 * - Call use cases
 * - Return JSON responses
 * 
 * Constraints:
 * - No business logic
 * - No rule definitions
 * - No domain logic
 * - Only orchestration and HTTP adaptation
 * 
 * This controller demonstrates the Dependency Inversion Principle:
 * it depends on abstractions (use cases) rather than concrete implementations.
 */
final class ValidationController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly ValidateDatasetsUseCase $validateDatasetsUseCase,
        private readonly ReportSerializer $reportSerializer,
        private readonly DatasetLoader $datasetLoader,
    ) {
    }

    /**
     * Validate datasets between two database connections.
     * 
     * This endpoint accepts:
     * - Source database connection configuration
     * - Target database connection configuration
     * - Dataset definition (tables, primary keys, column mappings)
     * 
     * Returns a validation report in JSON format.
     * 
     * @param Request $request HTTP request
     * @return JsonResponse Validation report or error response
     */
    public function validate(Request $request): JsonResponse
    {
        try {
            // 1. Transform HTTP request into DTO
            $dto = ValidationRequestDTO::fromArray($request->all());

            // 2. Convert DTO to domain objects
            $sourceConfig = $dto->toSourceConnectionConfig();
            $targetConfig = $dto->toTargetConnectionConfig();
            $datasetDefinition = $dto->toDatasetDefinition();
            $sourceCredentials = $dto->getSourceCredentials();
            $targetCredentials = $dto->getTargetCredentials();

            // 3. Create database drivers
            $sourceDriver = DriverFactory::create(
                $sourceConfig,
                $sourceCredentials['username'],
                $sourceCredentials['password']
            );

            $targetDriver = DriverFactory::create(
                $targetConfig,
                $targetCredentials['username'],
                $targetCredentials['password']
            );

            // 4. Test connections
            if (!$sourceDriver->testConnection()) {
                return $this->validationError('Failed to connect to source database');
            }

            if (!$targetDriver->testConnection()) {
                return $this->validationError('Failed to connect to target database');
            }

            // 5. Load datasets from both databases
            $sourceDataset = $this->datasetLoader->load($sourceDriver, $datasetDefinition, isSource: true);
            $targetDataset = $this->datasetLoader->load($targetDriver, $datasetDefinition, isSource: false);

            // 6. Execute validation use case
            $comparisonResult = $this->validateDatasetsUseCase->execute($sourceDataset, $targetDataset);

            // 7. Generate validation report
            $report = ValidationReport::create(
                id: 'validation-' . Str::uuid(),
                sourceDataset: $datasetDefinition,
                targetDataset: $datasetDefinition,
                result: $comparisonResult,
                metadata: [
                    'source_connection' => $sourceConfig->getIdentifier(),
                    'target_connection' => $targetConfig->getIdentifier(),
                    'source_rows' => count($sourceDataset),
                    'target_rows' => count($targetDataset),
                ]
            );

            // 8. Return serialized report
            return $this->successResponse($report);

        } catch (InvalidArgumentException $e) {
            // Invalid request structure or domain validation error
            return $this->validationError($e->getMessage());
        } catch (\PDOException $e) {
            // Database connection or query error
            Log::error('Database error during validation', [
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);

            return $this->validationError('Database error: ' . $e->getMessage());
        } catch (\Throwable $e) {
            // Unexpected error
            Log::error('Validation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->serverError();
        }
    }

    /**
     * Return validation error response.
     * 
     * @param string $message Error message
     * @return JsonResponse
     */
    private function validationError(string $message): JsonResponse
    {
        return response()->json([
            'error' => 'validation_error',
            'message' => $message,
        ], 422);
    }

    /**
     * Return server error response.
     * 
     * @return JsonResponse
     */
    private function serverError(): JsonResponse
    {
        return response()->json([
            'error' => 'internal_server_error',
            'message' => 'An unexpected error occurred during validation',
        ], 500);
    }

    /**
     * Return success response with validation report.
     * 
     * @param ValidationReport $report Validation report
     * @return JsonResponse
     */
    private function successResponse(ValidationReport $report): JsonResponse
    {
        $serialized = $this->reportSerializer->toArray($report);

        return response()->json([
            'status' => 'success',
            'report' => $serialized,
        ], 200);
    }
}

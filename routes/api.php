<?php

declare(strict_types=1);

use App\Http\Controllers\ValidationController;
use Illuminate\Support\Facades\Route;

/**
 * API Routes for MergeLynx
 * 
 * This file defines the HTTP API surface for dataset validation.
 * 
 * Principles:
 * - RESTful design
 * - Versioned endpoints (/api/v1)
 * - JSON-only communication
 * - Explicit and consistent error responses
 */

// API v1 routes
Route::prefix('v1')->group(function () {
    /**
     * POST /api/v1/validate
     * 
     * Validate datasets between two database connections.
     * 
     * Request body:
     * {
     *   "source_connection": {
     *     "driver": "postgresql",
     *     "host": "localhost",
     *     "port": 5432,
     *     "database": "legacy_db",
     *     "username": "user",
     *     "password": "pass"
     *   },
     *   "target_connection": {
     *     "driver": "mysql",
     *     "host": "localhost",
     *     "port": 3306,
     *     "database": "new_db",
     *     "username": "user",
     *     "password": "pass"
     *   },
     *   "dataset_definition": {
     *     "name": "users",
     *     "primary_key": ["id"],
     *     "column_mappings": {
     *       "id": "user_id",
     *       "name": "full_name",
     *       "email": "email_address"
     *     },
     *     "source_table": "users",
     *     "target_table": "app_users"
     *   }
     * }
     * 
     * Response:
     * {
     *   "status": "success",
     *   "report": { ... validation report ... }
     * }
     */
    Route::post('/validate', [ValidationController::class, 'validate'])
        ->name('api.v1.validate');
});

<?php

declare(strict_types=1);

namespace App\Application\Contracts;

/**
 * UseCase Interface
 * 
 * Generic application layer contract for all use cases.
 * 
 * Use cases orchestrate business logic defined in the domain layer
 * and coordinate infrastructure concerns (like persistence).
 * 
 * Constraints:
 * - No framework dependencies in this contract
 * - Each use case should have a single responsibility
 * - Use cases are entry points to the application layer
 * 
 * The execute method signature can be customized by implementations
 * depending on their specific needs.
 */
interface UseCase
{
    /**
     * Execute the use case
     * 
     * Implementations can define specific parameters and return types
     * based on their requirements.
     * 
     * @return mixed The result of the use case execution
     */
    public function execute(): mixed;
}

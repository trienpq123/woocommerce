<?php

namespace App\Services\Contracts;

interface DomainServiceInterface
{
    /**
     * Get paginated list of entities with filters
     *
     * @return mixed
     */
    public function getAll(array $filters = [], int $perPage = 15);

    /**
     * Find entity by ID
     *
     * @return mixed
     */
    public function findById(int $id);

    /**
     * Create new entity
     *
     * @return mixed
     */
    public function create(array $data);

    /**
     * Update existing entity
     *
     * @return mixed
     */
    public function update(int $id, array $data);

    /**
     * Delete entity
     */
    public function delete(int $id): bool;

    /**
     * Get entity validation rules
     */
    public function getValidationRules(): array;
}

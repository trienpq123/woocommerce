<?php

namespace App\Services;

use App\Repositories\Contracts\BaseRepositoryInterface;
use App\Services\Contracts\DomainServiceInterface;
use Illuminate\Database\Eloquent\Model;

abstract class BaseDomainService implements DomainServiceInterface
{
    /**
     * @var BaseRepositoryInterface
     */
    protected $repository;

    public function __construct(BaseRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * {@inheritdoc}
     */
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->repository->getAll($filters, $perPage);
    }

    /**
     * {@inheritdoc}
     */
    public function findById(int $id): ?Model
    {
        return $this->repository->find($id);
    }

    /**
     * {@inheritdoc}
     */
    public function create(array $data)
    {
        return $this->repository->create($data);
    }

    /**
     * {@inheritdoc}
     */
    public function update(int $id, array $data)
    {
        return $this->repository->update($id, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function delete(int $id): bool
    {
        return $this->repository->delete($id);
    }

    /**
     * {@inheritdoc}
     */
    abstract public function getValidationRules(): array;
}

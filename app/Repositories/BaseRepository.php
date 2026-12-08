<?php

namespace App\Repositories;

use App\Repositories\Contracts\BaseRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

abstract class BaseRepository implements BaseRepositoryInterface
{
    /**
     * The model instance.
     *
     * @var Model
     */
    protected $model;

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    public function all()
    {
        return $this->model->all();
    }

    /**
     * Retrieve a model by its ID.
     *
     * @param  int  $id  The ID of the model to retrieve.
     * @return Model|null The retrieved model.
     */
    public function find(int $id)
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update(int $id, array $data)
    {
        return $this->find($id)->update($data);
    }

    /**
     * Delete a model with the given id.
     *
     * @param  int  $id  The ID of the model to delete.
     * @return bool True if the model was successfully deleted, false otherwise.
     */
    public function delete(int $id)
    {
        return $this->find($id)->delete();
    }
}

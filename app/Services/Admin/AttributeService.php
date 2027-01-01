<?php

namespace App\Services\Admin;

use App\Models\Article;
use App\Repositories\Contracts\AttributeRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AttributeService
{
    protected $attributeRepo;

    protected $tagRepo;

    public function __construct(AttributeRepositoryInterface $attributeRepo, TagRepositoryInterface $tagRepo)
    {
        $this->attributeRepo = $attributeRepo;
        $this->tagRepo = $tagRepo;
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAll(?array $request = [], ?int $perPage = 15): LengthAwarePaginator
    {
        $attributes = $this->attributeRepo->getAll($request, $perPage);
        $attributes->each(function ($attribute) {
            $attribute = $this->rowTableAttribute($attribute);
        });

        return $attributes;
    }

    public function rowTableAttribute($attribute)
    {
        $attribute->created_at = $attribute->created_at->format('Y-m-d H:i:s');
        $attribute->edit_url = route('admin.ajax.attribute.show', $attribute->id);
        $attribute->delete_url = route('admin.ajax.attribute.destroy', $attribute->id);
        $attribute->modal = '.modal-update-open';
        $attribute->manage_attribute = '<a href="javascript:void(0)" 
                                            class="badge badge-primary badge-pill btn-rounded float-right waves-effect waves-light btn-attribute-manage" 
                                            data-id="'.$attribute->id.'" 
                                            data-toggle="modal" 
                                            data-target=".modal-attribute-manage">'.__('admin.attribute.manage_modal_label').'</a>';

        return $attribute;
    }

    /**
     * Retrieve a role by its ID.
     *
     * @param  $slug  The ID of the role to retrieve.
     * @return Article || null The role with the given ID, or null if not found.
     */
    public function findBySlug($slug)
    {
        return $this->attributeRepo->findBySlug($slug);
    }

    public function createAttribute(array $data)
    {
        $data['author_id'] = auth()->user()->id;

        if (isset($data['image']) && $data['image'] != null) {
            $data['image'] = $data['image']->store('article', 'public');
        }
        $attribute = $this->attributeRepo->create($data);

        if (! empty($data['tags'])) {
            $tagsId = $this->getTagsId($data['tags']);
            // sync the tags with the article
            $attribute->tags()->sync($tagsId);
        }

        return $attribute;
    }

    public function updateAttribute(string $slug, array $data)
    {
        $attribute = $this->findBySlug($slug);

        if (! $attribute) {
            return;
        }

        if (isset($data['image'])) {
            if ($attribute->image) {
                removeImage($attribute->image);
            }
            $data['image'] = $data['image']->store('article', 'public');
        }

        $attribute->update($data);
        if (! empty($data['tags'])) {
            $tagsId = $this->getTagsId($data['tags']);
            // sync the tags with the article
            $attribute->tags()->sync($tagsId);
        }
        \Log::info('attribute updated', $attribute->toArray());

        return $attribute;
    }

    private function getTagsId(string $tags)
    {
        $tags = explode(',', $tags);
        $tagsId = [];
        foreach ($tags as $tag) {
            $tag = $this->tagRepo->firstOrCreate($tag);
            $tagsId[] = $tag->id;
        }

        return $tagsId;
    }

    public function deleteAttribute(int $id)
    {
        return $this->attributeRepo->delete($id);
    }

    public function getAllPermissions(): array
    {
        return $this->attributeRepo->permissionsAdmin();
    }

    /**
     * Retrieve an array of the IDs of the permissions associated with the given role.
     *
     * @param  array  $role  The ID of the role to retrieve permissions for.
     * @return array Array of permission IDs.
     */
    public function getPermissionByRole(array $roles): array
    {

        if (empty($roles)) {
            return [];
        }

        $permissions = [];

        foreach ($roles as $roleId) {
            $role = $this->attributeRepo->findByRole($roleId);
            if ($role) {
                $permissions = array_merge($permissions, $role->permissions()->pluck('id')->toArray());
            }
        }

        return $permissions;
    }

    public function getLastestAttributes(int $limit = 10): Collection
    {
        return $this->attributeRepo->getLastestAttributes($limit);
    }

    public function getColumns(): array
    {
        return [
            ['field' => 'id', 'label' => '#'],
            ['field' => 'name', 'label' => __('admin.attributes.name')],
            ['field' => 'status', 'label' => __('admin.attributes.status')],
            ['field' => 'manage_attribute', 'label' => __('admin.attribute.manage_modal_label'), 'render' => true],
        ];
    }
}

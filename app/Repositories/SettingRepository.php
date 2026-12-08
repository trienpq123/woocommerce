<?php

namespace App\Repositories;

use App\Models\Setting;
use App\Repositories\Contracts\SettingRepositoryInterface;
use Illuminate\Support\Facades\DB;

class SettingRepository extends BaseRepository implements SettingRepositoryInterface
{
    protected $model;

    public function __construct(Setting $model)
    {
        $this->model = $model;
    }

    public function all()
    {
        return $this->model->all();
    }

    public function get($key, $default = null)
    {
        return $this->model->where('key', $key)->first() ?? $default;
    }

    public function set(array $data)
    {
        try {
            if (empty($data)) {
                throw new \InvalidArgumentException(__('admin.setting.empty_data'));
            }

            DB::beginTransaction();

            $settings = [];
            foreach ($data as $key => $value) {
                if (! is_string($key)) {
                    throw new \InvalidArgumentException('admin.setting.key_must_be_string');
                }
                $settings[] = ['key' => $key, 'value' => $value];
            }

            $this->model->upsert($settings, ['key'], ['value']);

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}

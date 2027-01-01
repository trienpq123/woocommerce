<?php

namespace App\Services\Admin;

use App\Repositories\Contracts\SettingRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class SettingService
{
    protected $settingRepo;

    public function __construct(SettingRepositoryInterface $settingRepo)
    {
        $this->settingRepo = $settingRepo;
    }

    /**
     * Retrieve all settings.
     *
     * @return Collection
     */
    public function all()
    {
        return $this->settingRepo->all();
    }

    /**
     * Retrieve a setting by its key.
     *
     * @param  string  $key  The key of the setting to retrieve.
     * @param  mixed  $default  The default value to return if the setting doesn't exist.
     * @return mixed The value of the setting or the default value.
     */
    public function get(string $key, $default = null)
    {
        return $this->settingRepo->get($key, $default);
    }

    /**
     * Set multiple settings.
     *
     * @param  array  $data  The settings to set.
     * @return bool Whether the settings were successfully set.
     */
    public function set(array $data)
    {
        if ($data['image']) {
            // delete old image
            $getSetting = $this->get('image');
            if ($getSetting) {
                Storage::delete(config('filesystems.disks.public.root').$getSetting);
            }
            $data['image'] = $this->handleImage($data['image']);
        }

        return $this->settingRepo->set($data);
    }

    private function handleImage($image)
    {
        $imageName = time().'_'.uniqid().'.'.$image->getClientOriginalExtension();
        $path = $image->storeAs('images', $imageName, 'public');

        return $path;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProfileUpdateRequest;
use App\Http\Requests\ChangePasswordRequest;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the authenticated admin's profile.
     */
    public function index(Request $request): View
    {
        breadcrumb_clear();
        breadcrumb_add(__('admin.profile.profile'), route('admin.profile.index'));

        return view('admin.pages.profile.index', [
            'admin' => $request->user('admin'),
        ]);
    }

    /**
     * Update the authenticated admin's profile information.
     * The route parameter is only accepted when it belongs to the current admin.
     */
    public function update(ProfileUpdateRequest $request, string $profile): RedirectResponse
    {
        $admin = $this->currentAdmin($request, $profile);

        $admin->fill($request->validated());

        if ($admin->isDirty('email')) {
            $admin->email_verified_at = null;
        }

        $admin->save();

        return redirect()->route('admin.profile.index')->with('success', __('Profile updated successfully'));
    }

    /**
     * Change the authenticated admin's password.
     */
    public function changePassword(ChangePasswordRequest $request, string $uuid): RedirectResponse
    {
        $admin = $this->currentAdmin($request, $uuid);

        $admin->forceFill([
            'password' => Hash::make($request->validated('password')),
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('admin.profile.index')->with('success', __('Password changed successfully'));
    }

    private function currentAdmin(Request $request, string $uuid): Admin
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        abort_unless(hash_equals((string) $admin->uuid, $uuid), 403);

        return $admin;
    }
}

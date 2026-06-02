<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Services\AuditService;
use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        if (!auth()->user()->isAdmin()) {
            session()->flash('error_message', 'Access denied. Admin privileges required.');
            return redirect('/market-management-system/dashboard.php');
        }

        return redirect('/market-management-system/users/index.php');
    }

    public function store(StoreUserRequest $request)
    {
        $user = User::create([
            'username' => $request->username,
            'email' => $request->email,
            'password_hash' => Hash::make($request->password),
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'role' => $request->role,
        ]);

        AuditService::log('Create', 'Users', $user->user_id, "Created user: {$request->username}");
        session()->flash('success_message', "User '{$request->full_name}' created successfully!");
        return redirect('/market-management-system/users/index.php');
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password_hash'] = Hash::make($data['password']);
        }
        unset($data['password']);

        $user->update($data);

        AuditService::log('Update', 'Users', $user->user_id, "Updated user: {$user->username}");
        session()->flash('success_message', 'User updated successfully!');
        return redirect('/market-management-system/users/index.php');
    }

    public function destroy($id)
    {
        if (!auth()->user()->isAdmin()) {
            session()->flash('error_message', 'Access denied.');
            return redirect('/market-management-system/users/index.php');
        }

        if ((int) $id === (int) auth()->id()) {
            session()->flash('error_message', 'You cannot delete your own account.');
            return redirect('/market-management-system/users/index.php');
        }

        $user = User::findOrFail($id);
        $name = $user->full_name;

        try {
            $user->delete();
            AuditService::log('Delete', 'Users', $id, "Deleted user: {$name}");
            session()->flash('success_message', "User '{$name}' deleted.");
        } catch (\Exception $e) {
            session()->flash('error_message', 'Cannot delete user. They may have related records.');
        }

        return redirect('/market-management-system/users/index.php');
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password_hash)) {
            session()->flash('error_message', 'Current password is incorrect.');
            return redirect('/market-management-system/settings.php');
        }

        $user->update(['password_hash' => Hash::make($request->new_password)]);

        AuditService::log('Update', 'Settings', $user->user_id, 'Changed password');
        session()->flash('success_message', 'Password changed successfully!');
        return redirect('/market-management-system/settings.php');
    }
}

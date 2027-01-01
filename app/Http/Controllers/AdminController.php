<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', ['users' => User::with('employee')->latest()->get()]);
    }
    public function toggleAccount(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'You cannot deactivate your own account.');
        $user->update(['is_active' => ! $user->is_active]);
        return back()->with('status', 'Account status updated.');
    }
}

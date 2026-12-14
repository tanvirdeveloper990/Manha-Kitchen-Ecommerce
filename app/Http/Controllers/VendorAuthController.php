<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class VendorAuthController extends Controller
{
    public function show(string $mode)
    {
        Inertia::setRootView('storefront');

        return Inertia::render('Auth', ['mode' => $mode, 'admin' => false, 'vendor' => true]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'shop_name' => 'required|string|max:120',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users',
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]{8,30}$/'],
            'address' => 'required|string|max:500',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ], [
            'email.unique' => 'This email is already used. Please use another email for your shop.',
            'phone.regex' => 'Enter a valid phone number.',
        ]);

        DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'],
                'address' => $data['address'],
            ]);
            $user->forceFill(['last_ip_address' => $request->ip()])->save();
            Vendor::create([
                'user_id' => $user->id,
                'shop_name' => $data['shop_name'],
                'slug' => Vendor::uniqueSlug($data['shop_name']),
                'phone' => $data['phone'],
                'address' => $data['address'],
            ]);
        });

        return redirect('/vendor/login')->with('success', 'Application submitted! You can sign in after the admin approves your shop.');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string', 'remember' => 'boolean']);
        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'is_admin' => false], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect. Please try again.']);
        }

        $vendor = $request->user()->vendor;
        $message = match (true) {
            ! $vendor => 'This is a customer account. Please use the customer sign in.',
            $vendor->status === 'pending' => 'Your shop is waiting for admin approval. We will activate it soon.',
            $vendor->status === 'rejected' => 'Your vendor application was not approved.'.($vendor->admin_note ? ' Reason: '.$vendor->admin_note : ''),
            $vendor->status === 'suspended' => 'Your vendor account is suspended. Please contact the admin.',
            ! $vendor->isApproved() => 'Your vendor account is not active yet.',
            default => null,
        };
        if ($message) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => $message]);
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_ip_address' => $request->ip()])->save();

        // Full page load: the seller center runs in the admin app, not the storefront app.
        $request->session()->flash('success', 'Welcome back, '.$vendor->shop_name.'!');

        return Inertia::location('/vendor/dashboard');
    }
}

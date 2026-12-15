<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Support\Facades\Auth;

class ChangePasswordController extends Controller
{
    public function show()
    {
        return view('auth.password');
    }

    public function update(ChangePasswordRequest $request)
    {
        $user = Auth::user();

        if (! $user->checkPassword($request->input('current_password'))) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini salah.'])->withInput();
        }

        $user->setPassword($request->input('password'));
        $user->save();

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }
}

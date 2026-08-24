<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RegisterMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterMemberRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterMemberRequest $request, RegisterMember $action): RedirectResponse
    {
        $result = $action->execute(
            $request->validated(),
            $request->ip(),
            $request->userAgent(),
        );

        Auth::guard('web')->login($result->user);
        $request->session()->regenerate();

        return to_route('verification.otp.show')->with(
            $result->otpQueued ? 'success' : 'error',
            $result->otpQueued
                ? 'Kode verifikasi telah dikirim. Periksa inbox atau folder spam.'
                : 'Akun dibuat, tetapi kode belum dapat dikirim. Coba kirim ulang dari halaman verifikasi.',
        );
    }
}

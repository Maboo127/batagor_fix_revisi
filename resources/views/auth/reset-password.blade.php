@extends('layouts.guest-auth')

@section('title', 'Buat Kata Sandi Baru')

@section('content')
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="bg-blue-950 px-6 py-5 text-white">
            <h1 class="text-xl font-bold">Buat Kata Sandi Baru</h1>
            <p class="mt-1 text-xs text-blue-200">Gunakan minimal 8 karakter yang kuat untuk keamanan akun.</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4 p-6">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kata Sandi Baru</label>
                <input id="password" name="password" type="password" required
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-orange-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
@endsection

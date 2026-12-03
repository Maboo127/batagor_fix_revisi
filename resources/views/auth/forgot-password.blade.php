@extends('layouts.guest-auth')

@section('title', 'Lupa Kata Sandi')

@section('content')
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="bg-blue-950 px-6 py-5 text-white">
            <h1 class="text-xl font-bold">Atur Ulang Kata Sandi</h1>
            <p class="mt-1 text-xs text-blue-200">Masukkan email akun Admin atau Pemilik untuk menerima tautan reset.</p>
        </div>

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4 p-6">
            @csrf

            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Alamat Email Terdaftar
                </label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       placeholder="nama@batagorpakno.test"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700">
                Kirim Tautan Reset
            </button>

            <div class="flex justify-between border-t border-slate-100 pt-4 text-xs dark:border-slate-800">
                <a href="{{ route('admin.login') }}" class="text-blue-900 hover:text-orange-600 dark:text-blue-300">← Login Admin</a>
                <a href="{{ route('owner.login') }}" class="text-blue-900 hover:text-orange-600 dark:text-blue-300">Login Owner →</a>
            </div>
        </form>
    </div>
@endsection

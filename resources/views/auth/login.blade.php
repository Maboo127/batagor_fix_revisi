@extends('layouts.guest-auth')

@section('title', $title)

@section('content')
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="bg-blue-950 px-6 py-5 text-white">
            <span class="inline-block rounded-full bg-orange-600 px-3 py-0.5 text-[11px] font-semibold tracking-wide uppercase">
                Akses Pemilik
            </span>
            <h1 class="mt-2 text-xl font-bold">{{ $title }}</h1>
            <p class="mt-1 text-xs text-blue-200">{{ $subtitle }}</p>
        </div>

        <form method="POST" action="{{ $postRoute }}" class="space-y-4 p-6">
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
                <label for="identity" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Username
                </label>
                <input id="identity" name="identity" type="text" value="{{ old('identity') }}" required autofocus
                       placeholder="Masukkan username"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Kata Sandi
                    </label>
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-orange-600 hover:underline dark:text-orange-400">
                        Lupa kata sandi?
                    </a>
                </div>
                <input id="password" name="password" type="password" required
                       placeholder="Masukkan kata sandi"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                <span>Ingat sesi login saya</span>
            </label>

            <button type="submit"
                    class="w-full rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700 focus:ring-2 focus:ring-orange-500/40 focus:outline-none">
                Masuk ke Dashboard
            </button>


        </form>
    </div>
@endsection

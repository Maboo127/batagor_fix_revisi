@php
    $defaultTheme = \App\Models\BusinessSetting::getValue('default_theme', 'light');
    $businessName = \App\Models\BusinessSetting::getValue('business_name', 'Batagor & Siomay Pak No');
    $currentUser = auth()->user();
    $navItems = [
        ['label'=>'Pemantauan Pesanan','icon'=>'🧾','module'=>'orders'],
        ['label'=>'Keuangan & Laba Rugi','icon'=>'📈','module'=>'finance'],
        ['label'=>'Audit Log','icon'=>'🛡️','module'=>'audit'],
        ['label'=>'Pengaturan Usaha','icon'=>'⚙️','module'=>'settings'],
    ];
@endphp
<!doctype html>
<html lang="id" data-default-theme="{{ $defaultTheme }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title','Konsol Pemilik') — {{ $businessName }}</title>
    <script>(function(){const saved=localStorage.getItem('pakno_theme')||document.documentElement.dataset.defaultTheme||'light';document.documentElement.classList.toggle('dark',saved==='dark')})();</script>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="internal-app min-h-screen antialiased">
<div class="internal-shell">
    <aside id="internalSidebar" class="internal-sidebar">
        <a href="{{ route('owner.dashboard') }}" class="brand-lockup">
            <img src="{{ asset('images/logo-pak-no.webp') }}" alt="Logo Pak No" class="h-11 w-11 rounded-xl object-contain bg-white p-1">
            <span class="brand-copy"><strong>{{ $businessName }}</strong><small>OWNER CONSOLE</small></span>
        </a>
        <details class="console-menu" open>
            <summary><span>☷</span> Konsol Pemilik <span class="console-chevron">⌄</span></summary>
            <nav class="sidebar-nav">
                @foreach($navItems as $item)
                    @php $active = request()->routeIs('owner.module') && request()->route('module') === $item['module']; @endphp
                    <a href="{{ route('owner.module',['module'=>$item['module']]) }}" class="sidebar-link {{ $active ? 'is-active' : '' }}"><span class="nav-icon">{{ $item['icon'] }}</span><span>{{ $item['label'] }}</span></a>
                @endforeach
            </nav>
        </details>
        <div class="sidebar-bottom">
            <div class="profile-card"><div class="profile-avatar">{{ strtoupper(mb_substr($currentUser?->name ?? 'P',0,1)) }}</div><div class="profile-info"><strong>{{ $currentUser?->name }}</strong><small>Pemilik Usaha</small></div></div>
            <form method="POST" action="{{ route('internal.logout') }}">@csrf<button class="logout-button" type="submit">↪ <span>Keluar dari akun</span></button></form>
        </div>
    </aside>
    <div id="mobileDrawer" class="mobile-sidebar hidden">
        <div class="mobile-nav-head"><strong>Konsol Pemilik</strong><button type="button" onclick="document.getElementById('mobileDrawer').classList.add('hidden')">✕</button></div>
        @foreach($navItems as $item)<a href="{{ route('owner.module',['module'=>$item['module']]) }}">{{ $item['icon'] }} {{ $item['label'] }}</a>@endforeach
        <form method="POST" action="{{ route('internal.logout') }}">@csrf<button type="submit">Keluar</button></form>
    </div>
    <section class="internal-main">
        <header class="topbar">
            <div class="topbar-left"><button class="mobile-menu-button" type="button" onclick="document.getElementById('mobileDrawer').classList.toggle('hidden')">☰</button><div><div class="eyebrow">OWNER WORKSPACE <span>•</span> {{ now()->translatedFormat('l, d F Y') }}</div><h1>@yield('page_title','Konsol Pemilik')</h1><p>@yield('page_subtitle',$businessName)</p></div></div>
            <div class="topbar-actions"><span class="secure-pill"><i></i> Sistem aktif</span><button type="button" class="theme-button" onclick="window.PakNoTheme.toggle()"><span data-theme-icon="moon">◐</span><span data-theme-icon="sun" class="hidden">☀</span><span data-theme-label>Mode gelap</span></button><a class="store-link" href="{{ route('home') }}" target="_blank">Lihat toko ↗</a></div>
        </header>
        <main class="page-content">
            @if(session('status'))<div class="flash-success"><span>✓</span>{{ session('status') }}</div>@endif
            @if($errors->any())<div class="flash-error"><strong>Periksa kembali data:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </main>
        <footer class="page-footer"><span>© {{ date('Y') }} {{ $businessName }}</span><span>Konsol Pemilik · Akses terbatas</span></footer>
    </section>
</div>
</body></html>

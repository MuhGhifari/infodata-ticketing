<div class="ph"><div><h1>Admin</h1><p>Pengaturan SLA, status, template langkah, kode tiket, tim, dan pengguna.</p></div>@yield('admin-actions')</div>
<nav class="tabs" aria-label="Pengaturan">
    <a href="{{ route('admin.sla.edit') }}" class="{{ request()->routeIs('admin.sla.*') ? 'on' : '' }}">Kebijakan SLA</a>
    <a href="{{ route('admin.statuses') }}" class="{{ request()->routeIs('admin.teams.statuses.*') ? 'on' : '' }}">Status &amp; alur</a>
    <a href="{{ route('admin.step-templates.edit') }}" class="{{ request()->routeIs('admin.step-templates.*') ? 'on' : '' }}">Template langkah</a>
    <a href="{{ route('admin.ticket-code.edit') }}" class="{{ request()->routeIs('admin.ticket-code.*') ? 'on' : '' }}">Kode tiket</a>
    <a href="{{ route('admin.teams.index') }}" class="{{ request()->routeIs('admin.teams.index') ? 'on' : '' }}">Tim</a>
    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'on' : '' }}">Pengguna</a>
</nav>
@if ($errors->any())<div class="errbox">{{ $errors->first() }}</div>@endif

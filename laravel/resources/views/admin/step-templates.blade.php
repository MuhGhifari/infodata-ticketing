@extends('layouts.app')
@section('title', 'Template langkah')
@php use App\Enums\TicketType; @endphp
@section('content')
@include('admin.partials.tabs')
<form method="POST" action="{{ route('admin.step-templates.update') }}">
    @csrf @method('PUT')
    <p class="hint" style="margin:-4px 0 14px">Daftar langkah awal untuk setiap tiket baru, per jenis. Satu langkah per baris. Engineer tetap bisa menambah, mengubah, atau menghapus langkah di masing-masing tiket.</p>
    <div class="tpls">
        @foreach (TicketType::cases() as $type)
            @php $steps = $templates[$type->value] ?? collect(); @endphp
            <div class="card"><div class="card-h"><x-badge.type :type="$type" /><span class="sub">{{ $steps->count() }} langkah</span></div>
                <div class="card-b"><textarea class="input" name="steps[{{ $type->value }}]" rows="6" aria-label="Langkah untuk {{ $type->label() }}">{{ $steps->pluck('text')->implode("\n") }}</textarea></div></div>
        @endforeach
    </div>
    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px"><a class="btn" href="{{ route('admin.step-templates.edit') }}">Batal</a><button class="btn primary">Simpan template</button></div>
</form>
@endsection

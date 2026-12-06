<label class="fl">Nama tim<input class="input" name="name" value="{{ $team?->name }}" required maxlength="100"></label>
<div class="two">
    <label class="fl">Kode<input class="input mono" name="code" value="{{ $team?->code }}" required maxlength="10" data-uppercase></label>
    <label class="fl">Warna<input class="input" type="color" name="color" value="{{ $team?->color ?? '#2563EB' }}"></label>
</div>
@if ($team)
    <input type="hidden" name="is_active" value="0">
    <label class="switch"><input type="checkbox" name="is_active" value="1" @checked($team->is_active)> Tim aktif</label>
@endif

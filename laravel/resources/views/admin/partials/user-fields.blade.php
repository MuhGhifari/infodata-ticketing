@php use App\Enums\Role; @endphp
<label class="fl">Nama<input class="input" name="name" value="{{ $user?->name }}" required maxlength="100"></label>
<div class="two">
    <label class="fl">Username<input class="input" name="username" value="{{ $user?->username }}" required maxlength="50" autocapitalize="none"></label>
    <label class="fl">Peran<select class="input" name="role">@foreach (Role::cases() as $role)<option value="{{ $role->value }}" @selected(($user?->role ?? Role::Engineer) === $role)>{{ $role->label() }}</option>@endforeach</select></label>
</div>
<label class="fl">Email<input class="input" type="email" name="email" value="{{ $user?->email }}" required maxlength="255"></label>
<div class="fl">Tim
    <div class="member-list">
        @foreach ($teams as $team)
            @php $membership = $user?->teams->firstWhere('id', $team->id); @endphp
            <div class="mrow"><label><input type="checkbox" name="teams[]" value="{{ $team->id }}" @checked($membership)> {{ $team->name }}</label>
                <label class="small muted"><input type="checkbox" name="lead_teams[]" value="{{ $team->id }}" @checked($membership?->pivot->is_lead)> Lead</label></div>
        @endforeach
    </div>
</div>
@if ($user)
    <input type="hidden" name="is_active" value="0">
    <label class="switch"><input type="checkbox" name="is_active" value="1" @checked($user->is_active)> Akun aktif</label>
@endif

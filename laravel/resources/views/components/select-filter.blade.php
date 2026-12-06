@props(['name', 'label', 'options', 'value' => null])
<select class="select {{ $value ? 'on' : '' }}" name="{{ $name }}" aria-label="{{ $label }}" data-autosubmit>
    <option value="">{{ $label }}</option>
    @foreach ($options as $optionValue => $optionLabel)
        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
    @endforeach
</select>

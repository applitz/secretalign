{{--
    Searchable country picker (Select2 is initialised globally on .country-select
    in layouts/app_base_horizontal). Stores the English country name.
    Usage: x-country-select tag with :selected="old('country', $user->country)"
--}}
@props(['selected' => null, 'name' => 'country', 'id' => 'country'])

@php
    $countries = \App\Support\Countries::all();
    $selected = is_string($selected) ? trim($selected) : $selected;
    // Show an old free-text value that is not in the list, so it is not lost silently.
    $isLegacy = $selected !== null && $selected !== '' && !in_array($selected, $countries, true);
@endphp

<select name="{{ $name }}" id="{{ $id }}"
    {{ $attributes->merge(['class' => 'form-select country-select' . ($errors->has($name) ? ' is-invalid' : '')]) }}
    data-placeholder="Select country">
    <option value=""></option>
    @if ($isLegacy)
        <option value="{{ $selected }}" selected>{{ $selected }} (please re-select)</option>
    @endif
    @foreach ($countries as $code => $country)
        <option value="{{ $country }}" data-code="{{ $code }}" data-aliases="{{ implode('|', \App\Support\Countries::aliasesFor($country)) }}" @selected($selected === $country)>{{ $country }}</option>
    @endforeach
</select>

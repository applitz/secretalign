{{-- Country, treatment plan and continue treatment filters. Logic: App\Support\PatientListFilters --}}
@php
    $filterUser = Auth::user();
    $filterCol = $filterCol ?? 'col-md-2';
@endphp
{{-- All patients of a doctor share the doctor's own country --}}
@if ($filterUser->role != 'doctor')
@php
    $filterCountries = \App\Support\PatientListFilters::countryOptions($filterUser->role == 'rep' ? $filterUser->id : null);
@endphp
<div class="{{ $filterCol }} mb-3">
    <div class="row align-items-center g-3">
        <div class="col-12">
            <h6 class="text-700 mb-0">Country: </h6>
        </div>
        <div class="col-12 position-relative">
            <select class="form-select form-select-sm country-select" id="ft_country" name="ft_country">
                <option value="all">All</option>
                @foreach ($filterCountries as $country)
                    <option value="{{ $country }}" @selected(request('ft_country') === $country) data-aliases="{{ implode('|', \App\Support\Countries::aliasesFor($country)) }}">{{ $country }}</option>
                @endforeach
                <option value="{{ \App\Support\PatientListFilters::NO_COUNTRY }}" @selected(request('ft_country') === \App\Support\PatientListFilters::NO_COUNTRY)>Country not set</option>
            </select>
        </div>
    </div>
</div>
@endif

<div class="{{ $filterCol }} mb-3">
    <div class="row align-items-center g-3">
        <div class="col-12">
            <h6 class="text-700 mb-0">Treatment Plan: </h6>
        </div>
        <div class="col-12 position-relative">
            <select class="form-select form-select-sm" id="ft_plan" name="ft_plan" style="border: 1px solid #aaa;">
                <option value="all">All</option>
                <option value="refinements" @selected(request('ft_plan') === 'refinements')>All refinements (Plan 2 and up)</option>
                @for ($plan = 1; $plan <= \App\Support\PatientListFilters::MAX_PLAN; $plan++)
                    <option value="{{ $plan }}" @selected(request('ft_plan') === (string) $plan)>Treatment Plan {{ $plan }}{{ $plan > 1 ? ' (Refinement ' . ($plan - 1) . ')' : '' }}</option>
                @endfor
            </select>
        </div>
    </div>
</div>

<div class="{{ $filterCol }} mb-3">
    <div class="row align-items-center g-3">
        <div class="col-12">
            <h6 class="text-700 mb-0">Continue Treatment: </h6>
        </div>
        <div class="col-12 position-relative">
            <select class="form-select form-select-sm" id="ft_continue" name="ft_continue" style="border: 1px solid #aaa;">
                <option value="all">All</option>
                <option value="yes" @selected(request('ft_continue') === 'yes')>Continued</option>
                <option value="open" @selected(request('ft_continue') === 'open')>Continued, not shipped yet</option>
                <option value="no" @selected(request('ft_continue') === 'no')>Never continued</option>
            </select>
        </div>
    </div>
</div>

@php
    $savedTierCountries = json_decode($order_detail->tier_production_countries ?? '', true);
    $savedTierCountries = is_array($savedTierCountries) ? $savedTierCountries : [];
@endphp

@once
    <style>
        .tier-country-option {
            display: inline-block;
            position: relative;
            margin: 0 8px 7px 0;
            cursor: pointer;
        }
        .tier-country-option input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .tier-country-flag {
            display: block;
            position: relative;
            padding: 3px;
            border: 2px solid transparent;
            border-radius: 6px;
            opacity: .3;
            filter: grayscale(1);
            transform: scale(.94);
            transition: opacity .18s ease, filter .18s ease, transform .18s ease, border-color .18s ease;
        }
        .tier-country-flag img {
            display: block;
            width: 50px;
            height: 30px;
            object-fit: cover;
            border-radius: 3px;
        }
        .tier-country-check {
            display: none;
            position: absolute;
            top: -7px;
            right: -7px;
            width: 21px;
            height: 21px;
            border: 2px solid #fff;
            border-radius: 50%;
            background: #20b26b;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            line-height: 17px;
            text-align: center;
            box-shadow: 0 2px 6px rgba(0, 0, 0, .22);
        }
        .tier-country-option input:checked + .tier-country-flag {
            border-color: #20b26b;
            opacity: 1;
            filter: none;
            transform: scale(1);
            box-shadow: 0 2px 8px rgba(32, 178, 107, .25);
        }
        .tier-country-option input:checked + .tier-country-flag .tier-country-check {
            display: block;
        }
        .tier-country-option:hover .tier-country-flag {
            opacity: .7;
            transform: scale(1);
        }
        .tier-country-option input:focus + .tier-country-flag {
            outline: 2px solid rgba(10, 172, 255, .35);
            outline-offset: 2px;
        }
        .tier-country-group.is-disabled {
            opacity: .45;
            pointer-events: none;
        }
        .tier-country-group.is-disabled .tier-country-flag {
            filter: grayscale(1);
            box-shadow: none;
        }
        .tier-country-not-selected {
            display: none;
            color: #94a3b8;
            font-size: 11px;
            font-weight: 600;
        }
        .tier-country-group.is-disabled .tier-country-not-selected {
            display: block;
        }
    </style>
@endonce

@if(@$countries && ($order_detail->type == 2 || $order_detail->type == 10))
    <tr class="tier-production-country-row">
        <td>
            <input type="hidden"
                   name="tier_production_country_present[{{ $order_detail->id }}]"
                   value="1">
            <div class="col-md-12">
                <div class="row">
                    <div class="col-md-6 col-xs-6 col-sm-6">
                        <h3 style="display:flex;justify-content:end;font-size:20px">
                            Production Country:
                        </h3>
                    </div>

                    <div class="col-md-6 col-xs-6 col-sm-6">
                        <div class="row">
                            @foreach([1, 2, 3] as $tier)
                                @php
                                    $tierEnabled = in_array($tier, $selected_tier);
                                    $selectedCountry = $savedTierCountries[$tier]
                                        ?? $savedTierCountries[(string) $tier]
                                        ?? $savedTierCountries[$tier - 1]
                                        ?? $order_detail->production_country;
                                    // If saved value is an array/list, take the first valid id
                                    if (is_array($selectedCountry)) {
                                        $selectedCountry = reset($selectedCountry);
                                    }
                                    // Default to China (id 2) when nothing is selected
                                    if ($selectedCountry === null || $selectedCountry === '' || (int) $selectedCountry === 0) {
                                        $selectedCountry = 2;
                                    }
                                    $selectedCountry = (int) $selectedCountry;
                                @endphp
                                <div class="col-md-4 col-xs-12 col-sm-4 tier-country-group {{ $tierEnabled ? '' : 'is-disabled' }}"
                                     data-tier="{{ $tier }}"
                                     data-detail-id="{{ $order_detail->id }}"
                                     style="border-left:1px solid #ddd;padding-bottom:8px;">
                                    <span class="tier-country-not-selected">Tier not selected</span>
                                    @foreach($countries as $country)
                                        @if($country->id != 1)
                                            <label class="tier-country-option"
                                                   for="tier-country-{{ $order_detail->id }}-{{ $tier }}-{{ $country->id }}">
                                                <input id="tier-country-{{ $order_detail->id }}-{{ $tier }}-{{ $country->id }}"
                                                       type="radio"
                                                       class="tier-production-country tier-production-country-{{ $order_detail->id }}-{{ $tier }}"
                                                       name="tier_production_country[{{ $order_detail->id }}][{{ $tier }}]"
                                                       value="{{ $country->id }}"
                                                       data-detail-id="{{ $order_detail->id }}"
                                                       data-tier="{{ $tier }}"
                                                       @unless($tierEnabled) disabled @endunless
                                                       @if($selectedCountry === (int) $country->id) checked @endif>
                                                <span class="tier-country-flag">
                                                    <img @if((int) $country->id === 2) class="flagchina" @endif
                                                         src="{{ 'https://erp.print247.us/storage/'.$country->image }}"
                                                         alt="{{ $country->name ?? ('Country '.$country->id) }}">
                                                    <span class="tier-country-check" aria-hidden="true">✓</span>
                                                </span>
                                            </label>
                                        @endif
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </td>
    </tr>

    <script>
        if (typeof window.syncTierProductionCountryRequirement !== 'function') {
            window.syncTierProductionCountryRequirement = function (tierCheckbox) {
                var project = tierCheckbox.closest('tr.count');
                if (!project) {
                    return;
                }

                var tier = String(tierCheckbox.getAttribute('data-tier') || tierCheckbox.value || '');
                var group = project.querySelector('.tier-country-group[data-tier="' + tier + '"]');
                if (!group) {
                    return;
                }

                var enabled = !!tierCheckbox.checked;
                group.classList.toggle('is-disabled', !enabled);
                group.querySelectorAll('input.tier-production-country').forEach(function (country) {
                    country.disabled = !enabled;
                });

                if (enabled) {
                    var anyChecked = group.querySelector('input.tier-production-country:checked');
                    if (!anyChecked) {
                        var china = group.querySelector('input.tier-production-country[value="2"]');
                        if (china) {
                            china.checked = true;
                        }
                    }
                }
            };
        }

        if (!window.tierProductionCountryRequirementBound) {
            window.tierProductionCountryRequirementBound = true;
            document.addEventListener('change', function (event) {
                if (event.target && event.target.matches && event.target.matches('.tier-checkbox-cascade')) {
                    window.syncTierProductionCountryRequirement(event.target);
                }
            });
        }
    </script>
@endif

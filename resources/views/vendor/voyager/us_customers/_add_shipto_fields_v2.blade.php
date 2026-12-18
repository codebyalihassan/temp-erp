@php
    $shipTo = $customer_shipto ?? null;
    $countries = $countries ?? collect();
    $selectedCountryId = old('country_id', $shipTo->country_id ?? null);
    $selectedStateId = old('state_id', $shipTo->state_id ?? null);
    $selectedCityId = old('city_id', $shipTo->city_id ?? null);
@endphp

<style>
    .ship-to-v2-wrap {
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 40%);
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 22px 20px 10px;
        margin-bottom: 10px;
    }
    .ship-to-v2-wrap .section-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 14px;
        padding-bottom: 8px;
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .ship-to-v2-wrap .section-title .badge-v2 {
        background: #4f46e5;
        color: #fff;
        font-size: 10px;
        border-radius: 999px;
        padding: 2px 8px;
        letter-spacing: .04em;
    }
    .ship-to-v2-wrap .section-sub {
        font-size: 12px;
        color: #64748b;
        margin: -8px 0 16px;
    }
    .ship-to-v2-wrap label.field-label {
        font-weight: 600;
        color: #334155;
        font-size: 12px;
        margin-bottom: 5px;
        display: block;
    }
    .ship-to-v2-wrap .form-control,
    .ship-to-v2-wrap .select2-container--default .select2-selection--single {
        border-radius: 6px !important;
        border-color: #cbd5e1 !important;
        min-height: 36px;
    }
    .ship-to-v2-wrap .input-icon-wrap {
        position: relative;
    }
    .ship-to-v2-wrap .input-icon-wrap > i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        z-index: 2;
    }
    .ship-to-v2-wrap .input-icon-wrap .form-control {
        padding-left: 34px;
    }
    .ship-to-v2-wrap .required-star {
        color: #dc2626;
    }
    .ship-to-v2-wrap .address-grid {
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 16px 12px 6px;
        margin-bottom: 8px;
    }
</style>

<div class="ship-to-v2-wrap">
    <h4 class="section-title">
        Personal Information
        <span class="badge-v2">WORLDWIDE v2</span>
    </h4>
    <p class="section-sub">Contact details for the shipment recipient.</p>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label class="field-label">Customer Name <span class="required-star">*</span></label>
                <input type="text" required class="form-control" name="name"
                       value="{{ old('name', $shipTo->name ?? '') }}"
                       placeholder="Recipient full name">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label class="field-label">Company Name <span class="required-star">*</span></label>
                <input type="text" required class="form-control" name="company_name"
                       value="{{ old('company_name', $shipTo->company_name ?? '') }}"
                       placeholder="Company / business name">
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group input-icon-wrap">
                <label class="field-label">Phone <span class="required-star">*</span></label>
                <i class="fa fa-phone"></i>
                <input type="text" required class="form-control" name="phone_no"
                       value="{{ old('phone_no', $shipTo->phone_no ?? '') }}"
                       placeholder="Phone">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group input-icon-wrap">
                <label class="field-label">Mobile</label>
                <i class="fa fa-mobile"></i>
                <input type="text" class="form-control" name="mobile"
                       value="{{ old('mobile', $shipTo->mobile ?? '') }}"
                       placeholder="Mobile">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group input-icon-wrap">
                <label class="field-label">WhatsApp</label>
                <i class="fa fa-whatsapp"></i>
                <input type="text" class="form-control" name="whatsapp"
                       value="{{ old('whatsapp', $shipTo->whatsapp ?? '') }}"
                       placeholder="WhatsApp">
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="form-group">
                <label class="field-label">Email</label>
                <input type="email" class="form-control" name="email"
                       value="{{ old('email', $shipTo->email ?? '') }}"
                       placeholder="name@example.com">
            </div>
        </div>
    </div>

    <h4 class="section-title" style="margin-top: 18px;">Shipment Address</h4>
    <p class="section-sub">Select country first, then state/province and city (when available).</p>

    <div class="address-grid">
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label class="field-label">Country <span class="required-star">*</span></label>
                    <select name="country_id" id="ship_to_v2_country" class="form-control select2" required
                            data-selected="{{ $selectedCountryId }}">
                        <option value="">Select country</option>
                        @foreach($countries as $countryRow)
                            <option value="{{ $countryRow->id }}"
                                @if((int) $selectedCountryId === (int) $countryRow->id) selected @endif>
                                {{ trim(($countryRow->emoji ? $countryRow->emoji.' ' : '').$countryRow->name) }}
                                @if(!empty($countryRow->iso2)) ({{ $countryRow->iso2 }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4" id="ship_to_v2_state_wrap">
                <div class="form-group">
                    <label class="field-label">State / Province</label>
                    <select name="state_id" id="ship_to_v2_state" class="form-control select2"
                            data-selected="{{ $selectedStateId }}">
                        <option value="">Select state / province</option>
                    </select>
                    <small class="text-muted" id="ship_to_v2_state_hint" style="display:none;">No states/provinces for this country.</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label class="field-label">City <span class="required-star">*</span></label>
                    <select name="city_id" id="ship_to_v2_city" class="form-control select2" required
                            data-selected="{{ $selectedCityId }}">
                        <option value="">Select city</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label class="field-label">Zip / Postal Code <span class="required-star">*</span></label>
                    <input type="text" required class="form-control" name="zipcode"
                           value="{{ old('zipcode', $shipTo->zipcode ?? '') }}"
                           placeholder="Zip / postal code">
                </div>
            </div>
            <div class="col-md-8">
                <div class="form-group">
                    <label class="field-label">Str / Apt / Bld <span class="required-star">*</span></label>
                    <input type="text" required class="form-control" name="street"
                           value="{{ old('street', $shipTo->street ?? '') }}"
                           placeholder="Street, apartment, suite, or building">
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label class="field-label">Address <span class="text-muted">(optional)</span></label>
                    <input type="text" class="form-control" name="address"
                           value="{{ old('address', $shipTo->address ?? '') }}"
                           placeholder="Additional address line (optional)">
                </div>
            </div>
        </div>
    </div>
</div>

@once
@push('javascript')
<script>
(function () {
    function initSelect2($el) {
        if (!$el.length || typeof $el.select2 !== 'function') {
            return;
        }
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
        $el.select2({
            width: '100%',
            placeholder: $el.find('option:first').text() || 'Select',
            allowClear: true
        });
    }

    function fillSelect($el, rows, selectedId, placeholder) {
        var html = '<option value="">' + (placeholder || 'Select') + '</option>';
        (rows || []).forEach(function (row) {
            var selected = selectedId && String(selectedId) === String(row.id) ? ' selected' : '';
            var label = row.name || row.country || ('#' + row.id);
            if (row.code) {
                label += ' (' + row.code + ')';
            }
            html += '<option value="' + row.id + '"' + selected + '>' + label + '</option>';
        });
        $el.html(html);
        initSelect2($el);
        if (selectedId) {
            $el.val(String(selectedId)).trigger('change.select2');
        }
    }

    function loadStates(countryId, selectedStateId, thenLoadCities) {
        var $state = $('#ship_to_v2_state');
        var $hint = $('#ship_to_v2_state_hint');
        fillSelect($state, [], null, 'Select state / province');
        $hint.hide();

        if (!countryId) {
            if (thenLoadCities) {
                thenLoadCities(null);
            }
            return;
        }

        $.getJSON('{{ url('admin/ship-to-v2/states') }}', { country_id: countryId })
            .done(function (res) {
                var rows = (res && res.data) ? res.data : [];
                fillSelect($state, rows, selectedStateId, 'Select state / province');
                if (!rows.length) {
                    $hint.show();
                }
                if (thenLoadCities) {
                    thenLoadCities(selectedStateId || null);
                }
            })
            .fail(function () {
                if (thenLoadCities) {
                    thenLoadCities(null);
                }
            });
    }

    function loadCities(countryId, stateId, selectedCityId) {
        var $city = $('#ship_to_v2_city');
        fillSelect($city, [], null, 'Select city');

        if (!countryId) {
            return;
        }

        var params = { country_id: countryId };
        if (stateId) {
            params.state_id = stateId;
        }

        $.getJSON('{{ url('admin/ship-to-v2/cities') }}', params)
            .done(function (res) {
                var rows = (res && res.data) ? res.data : [];
                fillSelect($city, rows, selectedCityId, 'Select city');
            });
    }

    function bootShipToV2() {
        var $country = $('#ship_to_v2_country');
        var $state = $('#ship_to_v2_state');
        var $city = $('#ship_to_v2_city');
        if (!$country.length) {
            return;
        }

        initSelect2($country);
        initSelect2($state);
        initSelect2($city);

        var countryId = $country.val() || $country.data('selected');
        var stateId = $state.data('selected');
        var cityId = $city.data('selected');

        if (countryId) {
            $country.val(String(countryId)).trigger('change.select2');
            loadStates(countryId, stateId, function (resolvedStateId) {
                loadCities(countryId, resolvedStateId || stateId || null, cityId);
            });
        }

        $country.off('change.shipToV2').on('change.shipToV2', function () {
            var cid = $(this).val();
            loadStates(cid, null, function () {
                loadCities(cid, null, null);
            });
        });

        $state.off('change.shipToV2').on('change.shipToV2', function () {
            loadCities($country.val(), $(this).val(), null);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootShipToV2);
    } else {
        bootShipToV2();
    }
    setTimeout(bootShipToV2, 300);
})();
</script>
@endpush
@endonce

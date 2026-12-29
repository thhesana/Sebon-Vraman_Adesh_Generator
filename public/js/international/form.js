/**
 * International TADA add / edit form.
 * Configuration comes from window.APP (set by the Blade view), see international/add|edit.blade.php.
 */
$(document).ready(function () {
    const cfg = window.APP;
    let addedEmployees = (cfg.initialEmployees || []).map(function (emp) {
        return {
            code: emp.code,
            name: emp.name,
            level: emp.level,
            usd: emp.usd,
            tadaId: emp.tadaId,
            dressAllowance: !!emp.dressAllowance
        };
    });

    function esc(v) {
        return $('<div>').text(v === undefined || v === null ? '' : v).html();
    }

    // Allowance type: chosen on the add page (#allowanceType), fixed per batch on the edit page (cfg.allowanceType).
    // 1 = Type a General & 33%, 2 = Type b 50% Receiving Country (half the level rate),
    // 3 = Type c Host / Sponsored (per date: ticked dates USD 25, others as Type a / b).
    function allowanceType() {
        const sel = $('#allowanceType');
        return String(sel.length ? (sel.val() || '') : (cfg.allowanceType || '1'));
    }

    // Type c: hosted by a 50% receiving country (checkbox on the add page, fixed on the edit page).
    function hostHalf() {
        const box = $('#hostReceiving50');
        return box.length ? box.is(':checked') : !!cfg.host50;
    }

    // Country / city list in use: Type c follows Type b when hosted by a 50% receiving country, else Type a.
    function listType() {
        const type = allowanceType();
        return type === '3' ? (hostHalf() ? '2' : '1') : type;
    }

    // Per-day USD of the days that are not sponsored.
    function usdFor(emp) {
        const usd = parseFloat(emp.usd) || 0;
        return listType() === '2' ? usd * 0.5 : usd;
    }

    // ── Type c: one checkbox per travel date ──────────────────────────────────
    const ticked = new Set((cfg.sponsoredDates || []).map(String));

    function isoDate(d) { return d.toISOString().slice(0, 10); }

    // Every date weighs 1 day, the last date 0.5 (same total as the travel days).
    function dayWeights(start, end) {
        const out = [];
        if (!start || !end) { return out; }
        const from = new Date(start + 'T00:00:00Z'), to = new Date(end + 'T00:00:00Z');
        if (isNaN(from) || isNaN(to) || to < from) { return out; }
        for (let d = new Date(from); d <= to; d.setUTCDate(d.getUTCDate() + 1)) {
            out.push({ date: isoDate(d), weight: 1 });
            if (out.length > 400) { break; }
        }
        out[out.length - 1].weight = 0.5;
        return out;
    }

    function bsOf(ad) {
        if (typeof window.NepaliFunctions === 'undefined') { return ''; }
        try { return NepaliFunctions.AD2BS(ad, 'YYYY-MM-DD', 'YYYY-MM-DD') || ''; } catch (e) { return ''; }
    }

    function renderSponsoredDays() {
        const box = $('#sponsoredDays');
        if (!box.length) { return; }
        const days = dayWeights($('#startDate').val(), $('#endDate').val());
        box.empty();
        if (!days.length) {
            box.append('<span class="text-muted">Select the travel dates first.</span>');
            $('#sponsoredSummary').text('');
            return;
        }
        const weekday = { weekday: 'short', timeZone: 'UTC' };
        days.forEach(function (day) {
            const id = 'sponsored-' + day.date;
            const on = ticked.has(day.date);
            const bs = bsOf(day.date);
            const label = $('<label class="sponsored-day"></label>').attr('for', id).toggleClass('is-ticked', on);
            label.append($('<input type="checkbox" class="form-check-input sponsored-check" name="sponsored_dates[]">')
                .attr('id', id).val(day.date).prop('checked', on).data('weight', day.weight));
            const text = $('<span></span>');
            text.append($('<strong></strong>').text(day.date + ' (' + new Date(day.date + 'T00:00:00Z').toLocaleDateString('en-US', weekday) + ')'));
            text.append($('<small></small>').text((bs ? 'BS ' + bs + ' · ' : '') + (day.weight === 1 ? '1 day' : '½ day')));
            label.append(text);
            label.append($('<span class="sponsored-rule"></span>'));
            box.append(label);
        });
        updateSponsoredSummary();
    }

    // Info column of a date: ticked = flat USD 25 (12.50 for the half last date), else the अनुसूची ८ / नियम ४७ daily allowance.
    function sponsoredRuleText(checked, weight) {
        if (checked) { return 'USD ' + (25 * weight).toFixed(2).replace(/\.00$/, ''); }
        return 'अनुसूची ८ (नियम ४७ बमोजिमको दैनिक भत्ता)' + (hostHalf() ? ' – ५०%' : '');
    }

    function updateSponsoredSummary() {
        let normal = 0, sponsored = 0;
        $('.sponsored-check').each(function () {
            const w = parseFloat($(this).data('weight')) || 0;
            if (this.checked) { sponsored += w; } else { normal += w; }
            $(this).closest('.sponsored-day').find('.sponsored-rule').text(sponsoredRuleText(this.checked, w));
        });
        $('#sponsoredSummary').text('Normal: ' + normal + ' day(s) · Sponsored (USD 25/day): ' + sponsored + ' day(s)');
    }

    $(document).on('change', '.sponsored-check', function () {
        if (this.checked) { ticked.add(this.value); } else { ticked.delete(this.value); }
        $(this).closest('.sponsored-day').toggleClass('is-ticked', this.checked);
        updateSponsoredSummary();
    });

    $('#startDate, #endDate').on('change', function () {
        if (allowanceType() === '3') { renderSponsoredDays(); }
    });

    // ── Select2 init ──────────────────────────────────────────────────────────
    $('#countrySelect').select2({ placeholder: 'Select a country', allowClear: true, width: '100%' });
    $('#citySelect').select2({ placeholder: cfg.cityPlaceholder, allowClear: true, width: '100%' });
    $('#tadaVerifierSelect').select2({ placeholder: 'Select TADA Verifier', allowClear: true, width: '100%' });
    $('#employeeDropdown').select2({ placeholder: 'Search and select employee by name...', allowClear: true, width: '100%' });

    // ── Country → City AJAX ───────────────────────────────────────────────────
    $('#countrySelect').on('change', function () {
        const countryId = $(this).val();
        const citySelect = $('#citySelect');
        const cityLoading = $('#cityLoading');

        if (countryId) {
            cityLoading.show();
            citySelect.prop('disabled', true);
            citySelect.empty().append('<option value="">Loading cities...</option>');

            $.ajax({
                url: cfg.citiesUrl.replace('__ID__', countryId),
                type: 'GET',
                dataType: 'json',
                cache: false,
                success: function (response) {
                    citySelect.empty();
                    citySelect.append('<option value="">-- Select City --</option>');

                    // Type b list: only cities flagged 50% receiving; Type a list: only cities NOT flagged.
                    const half = listType() === '2';
                    const general = listType() === '1';
                    const cities = (response.success && response.data ? response.data : [])
                        .filter(function (city) { return half ? city.receiving50 : (general ? !city.receiving50 : true); })
                        .sort(function (a, b) { return String(a.City_name).localeCompare(String(b.City_name)); });

                    if (cities.length > 0) {
                        $.each(cities, function (index, city) {
                            citySelect.append($('<option></option>').val(city.City_id).text(city.City_name));
                        });
                        citySelect.prop('disabled', false);
                        if (cfg.oldCityId) { citySelect.val(cfg.oldCityId); }
                    } else {
                        citySelect.append($('<option value=""></option>').text(half ? 'No 50% receiving cities in this country' : 'No cities available'));
                    }

                    citySelect.select2('destroy').select2({ placeholder: 'Select a city', allowClear: true, width: '100%' });
                    cityLoading.hide();
                },
                error: function (xhr, status, error) {
                    console.error('AJAX Error:', error);
                    alert('Error loading cities. Please try again.');
                    citySelect.empty().append('<option value="">-- Error Loading Cities --</option>');
                    citySelect.prop('disabled', false);
                    cityLoading.hide();
                }
            });
        } else {
            citySelect.empty().append('<option value="">-- Select Country First --</option>');
            citySelect.prop('disabled', true);
            citySelect.select2('destroy').select2({ placeholder: 'Select country first', allowClear: true, width: '100%' });
        }
    });

    // ── Employee table ────────────────────────────────────────────────────────
    function renderEmployeeTable() {
        const tbody = $('#employeeTableBody');
        tbody.empty();

        if (addedEmployees.length === 0) {
            tbody.html(
                '<tr><td colspan="7" class="empty-state">' + esc(cfg.emptyText) + '</td></tr>'
            );
        } else {
            addedEmployees.forEach(function (emp, index) {
                tbody.append(`
                    <tr>
                        <td>${index + 1}</td>
                        <td>${esc(emp.name)}</td>
                        <td>${esc(emp.code)}</td>
                        <td>${esc(emp.level)}</td>
                        <td class="num">${usdFor(emp).toFixed(2)}</td>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input dress-allowance-check"
                                   id="dress-${index}" data-index="${index}"
                                   aria-label="Dress allowance for ${esc(emp.name)}"
                                   ${emp.dressAllowance ? 'checked' : ''}>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger btn-remove" data-index="${index}">Remove</button>
                        </td>
                    </tr>`);
            });
        }
        updateHiddenInput();
    }

    function updateHiddenInput() {
        $('#employeeData').val(addedEmployees.map(function (emp) {
            return emp.code + ':' + (emp.dressAllowance ? 1 : 0);
        }).join(','));
    }

    function updateSubmitButton() {
        $('#submitBtn').prop('disabled', addedEmployees.length === 0);
    }

    $('#btnAddEmployee').on('click', function () {
        const selectedOption = $('#employeeDropdown option:selected');
        const empCode = selectedOption.val();

        if (!empCode) { alert('Please select an employee first!'); return; }
        if (addedEmployees.some(function (emp) { return emp.code === empCode; })) { alert('This employee is already added!'); return; }

        addedEmployees.push({
            code: empCode,
            name: selectedOption.data('name'),
            level: selectedOption.data('level'),
            usd: selectedOption.data('usd'),
            tadaId: selectedOption.data('tada-id'),
            dressAllowance: false
        });

        renderEmployeeTable();
        $('#employeeDropdown').val('').trigger('change');
        updateSubmitButton();
    });

    $(document).on('change', '.dress-allowance-check', function () {
        addedEmployees[$(this).data('index')].dressAllowance = $(this).is(':checked');
        updateHiddenInput();
    });

    $(document).on('click', '.btn-remove', function () {
        if (confirm('Are you sure you want to remove this employee?')) {
            addedEmployees.splice($(this).data('index'), 1);
            renderEmployeeTable();
            updateSubmitButton();
        }
    });

    // ── Date validation ───────────────────────────────────────────────────────
    $('#startDate, #endDate').on('change', function () {
        const s = $('#startDate').val(), e = $('#endDate').val();
        if (s && e && new Date(e) < new Date(s)) {
            alert('End date cannot be before start date!');
            $('#endDate').val('');
        }
    });

    // ── Cancel button ─────────────────────────────────────────────────────────
    $('[data-href]').on('click', function () {
        window.location.href = $(this).data('href');
    });

    // ── Form submit guard ─────────────────────────────────────────────────────
    $('#tadaForm').on('submit', function (e) {
        if (addedEmployees.length === 0) {
            e.preventDefault();
            alert('Please add at least one employee before submitting!');
            return false;
        }
        $('#submitBtn').prop('disabled', true).html(cfg.submittingText);
    });

    // ── Restore state after a failed submit (add form) ────────────────────────
    if (cfg.oldEmployeeData) {
        cfg.oldEmployeeData.split(',').forEach(function (entry) {
            const parts = entry.split(':');
            if (parts.length !== 2) return;
            const opt = $('#employeeDropdown option').filter(function () { return this.value === parts[0].trim(); });
            if (!opt.length) return;
            addedEmployees.push({
                code: parts[0].trim(), name: opt.data('name'), level: opt.data('level'),
                usd: opt.data('usd'), tadaId: opt.data('tada-id'), dressAllowance: parts[1] === '1'
            });
        });
    }

    // ── Allowance type → Country AJAX (add page) ──────────────────────────────
    function resetCity(text) {
        $('#citySelect').empty().append($('<option value=""></option>').text(text)).prop('disabled', true)
            .select2('destroy').select2({ placeholder: cfg.cityPlaceholder, allowClear: true, width: '100%' });
    }

    function loadCountries(type, selectedId) {
        const countrySelect = $('#countrySelect');
        const loading = $('#countryLoading');
        countrySelect.prop('disabled', true).empty().append('<option value="">Loading countries...</option>');
        resetCity('-- Select Country First --');
        loading.show();

        $.ajax({
            url: cfg.countriesUrl,
            type: 'GET',
            data: { type: type },
            dataType: 'json',
            cache: false,
            success: function (response) {
                if (listType() !== type) { return; } // a newer choice is loading
                countrySelect.empty().append('<option value="">-- Select Country --</option>');
                if (response.success && response.data && response.data.length > 0) {
                    $.each(response.data, function (index, country) {
                        countrySelect.append($('<option></option>').val(country.Country_id).text(country.Country_name));
                    });
                    countrySelect.prop('disabled', false);
                } else {
                    countrySelect.empty().append('<option value="">No countries for this allowance type</option>');
                }
                countrySelect.select2('destroy').select2({ placeholder: 'Select a country', allowClear: true, width: '100%' });
                if (selectedId && countrySelect.find('option').filter(function () { return this.value === selectedId; }).length) {
                    countrySelect.val(selectedId).trigger('change'); // loads the cities, keeps cfg.oldCityId
                }
                loading.hide();
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error:', error);
                alert('Error loading countries. Please try again.');
                countrySelect.empty().append('<option value="">-- Error Loading Countries --</option>');
                loading.hide();
            }
        });
    }

    // ── Add City (Type a and Type b) ──────────────────────────────────────────
    function resetAddCity() {
        $('#addCityForm').addClass('d-none');
        $('#newCityName').val('');
        $('#addCityMsg').text('').removeClass('text-danger text-success');
        $('#btnShowAddCity').prop('disabled', !$('#countrySelect').val());
    }

    $('#countrySelect').on('change', resetAddCity);

    $('#btnShowAddCity').on('click', function () {
        $('#addCityForm').removeClass('d-none');
        $('#newCityName').trigger('focus');
    });

    $('#btnCancelCity').on('click', resetAddCity);

    $('#newCityName').on('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); $('#btnSaveCity').trigger('click'); }
    });

    $('#btnSaveCity').on('click', function () {
        const countryId = $('#countrySelect').val();
        const name = $.trim($('#newCityName').val());
        const msg = $('#addCityMsg');
        if (!countryId) { msg.text('Select a country first.').addClass('text-danger'); return; }
        if (!name) { msg.text('Please enter the city name.').addClass('text-danger'); return; }

        const btn = $(this).prop('disabled', true);
        $.ajax({
            url: cfg.cityStoreUrl.replace('__ID__', countryId),
            type: 'POST',
            data: { city_name: name, allowance_type: listType() },
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            dataType: 'json',
            success: function (response) {
                const city = response.data;
                const citySelect = $('#citySelect');
                // Drop "No 50% receiving cities..." style placeholders, keep one "-- Select City --".
                citySelect.find('option[value=""]').remove();
                citySelect.prepend('<option value="">-- Select City --</option>');
                if (!citySelect.find('option').filter(function () { return this.value === String(city.City_id); }).length) {
                    citySelect.append($('<option></option>').val(city.City_id).text(city.City_name));
                }
                citySelect.prop('disabled', false).val(String(city.City_id)).trigger('change');
                $('#addCityForm').addClass('d-none');
                $('#newCityName').val('');
                msg.text(response.message).removeClass('text-danger').addClass('text-success');
            },
            error: function (xhr) {
                const r = xhr.responseJSON || {};
                const text = (r.errors && r.errors.city_name && r.errors.city_name[0]) || r.message || 'Could not add the city.';
                msg.text(text).removeClass('text-success').addClass('text-danger');
            },
            complete: function () { btn.prop('disabled', false); }
        });
    });

    function applyAllowanceType(selectedCountryId) {
        const type = allowanceType();
        const usable = type === '1' || type === '2' || type === '3';
        $('#addCityBox').toggleClass('d-none', !usable); // new city flag: 0 on the Type a list, 1 on the Type b list
        resetAddCity();
        $('#allowanceSection').toggleClass('d-none', !usable);
        $('#hostBox').toggleClass('d-none', type !== '3');
        $('#sponsoredBox').toggleClass('d-none', type !== '3');
        $('#allowanceTypeHelp').text((cfg.allowanceHelp || {})[type] || '');
        renderEmployeeTable();
        if (type === '3') { renderSponsoredDays(); }
        if (usable) { loadCountries(listType(), selectedCountryId || ''); }
    }

    // Type c host checkbox: switches the country / city list (and the rate of the days not sponsored).
    $('#hostReceiving50').on('change', function () {
        cfg.oldCityId = '';
        renderEmployeeTable();
        updateSponsoredSummary();
        loadCountries(listType(), '');
    });

    renderEmployeeTable();
    updateSubmitButton();

    if ($('#allowanceType').length) {
        $('#allowanceType').on('change', function () {
            cfg.oldCityId = '';
            applyAllowanceType('');
        });
        // Restore after a failed submit: same type, country and city.
        if (allowanceType()) { applyAllowanceType(cfg.oldCountryId); }
    }

    if (cfg.loadCitiesOnInit && $('#countrySelect').val()) { $('#countrySelect').trigger('change'); }

    // Edit page of a Type c batch: show its dates with the saved ticks.
    if (!$('#allowanceType').length && allowanceType() === '3') { renderSponsoredDays(); }
});

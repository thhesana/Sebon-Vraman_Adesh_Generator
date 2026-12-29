/*
 * International TADA: BS (Bikram Sambat) travel dates, converted with the Nepali date picker library.
 *
 * Add / edit form: every AD date input [data-bs-pair="#bsId"] has a BS input below it with the Nepali
 *   date picker (travelDateStartBS / travelDateEndBS; the form date's BS is a helper only). Both stay in step.
 * List page: AD dates of rows still missing BS ([data-intl-missing-bs]) are converted and sent to
 *   window.APP.intlBsSyncUrl so older or script-less saves get filled.
 */
(function () {
    function ready(fn) {
        if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
    }

    function adToBs(ad) {
        if (!ad || typeof window.NepaliFunctions === 'undefined') { return ''; }
        try { return NepaliFunctions.AD2BS(ad, 'YYYY-MM-DD', 'YYYY-MM-DD') || ''; } catch (e) { return ''; }
    }

    // "2081-1-5" / "2081/01/05" -> "2081-01-05"; '' when it is not a valid BS date.
    function normaliseBs(value) {
        const m = String(value || '').trim().match(/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/);
        if (!m) { return ''; }
        const bs = m[1] + '-' + ('0' + m[2]).slice(-2) + '-' + ('0' + m[3]).slice(-2);
        return bsToAd(bs) ? bs : '';
    }

    function bsToAd(bs) {
        if (!bs || typeof window.NepaliFunctions === 'undefined') { return ''; }
        try { return NepaliFunctions.BS2AD(bs, 'YYYY-MM-DD', 'YYYY-MM-DD') || ''; } catch (e) { return ''; }
    }

    // A native event also reaches handlers bound with jQuery (form.js end-before-start check).
    function fire(el, type) {
        el.dispatchEvent(new Event(type, { bubbles: true }));
    }

    /*
     * Each AD date input [data-bs-pair="#bsId"] has a BS text input right below it (Nepali date picker
     * by Sajan Maharjan). Picking or typing either date fills the other one.
     */
    function initForm() {
        const pairs = Array.from(document.querySelectorAll('input[data-bs-pair]'));
        if (!pairs.length) { return; }

        pairs.forEach(function (adInput) {
            const bsInput = document.querySelector(adInput.dataset.bsPair);
            if (!bsInput) { return; }
            let busy = false;

            function fromAd() {
                if (busy) { return; }
                bsInput.value = adToBs(adInput.value);
                bsInput.classList.remove('is-invalid');
            }

            function fromBs(commit) {
                const raw = bsInput.value.trim();
                const bs = normaliseBs(raw);
                if (!raw) {
                    bsInput.classList.remove('is-invalid');
                    if (commit && adInput.value) { adInput.value = ''; busy = true; fire(adInput, 'change'); busy = false; }
                    return;
                }
                if (!bs) { if (commit) { bsInput.classList.add('is-invalid'); } return; }
                bsInput.classList.remove('is-invalid');
                if (commit) { bsInput.value = bs; }
                const ad = bsToAd(bs);
                if (ad && ad !== adInput.value) {
                    adInput.value = ad;
                    busy = true; fire(adInput, 'change'); busy = false;
                    // form.js may clear the AD date (end before start): mirror that.
                    if (!adInput.value) { bsInput.value = ''; }
                }
            }

            if (typeof bsInput.NepaliDatePicker === 'function') {
                bsInput.NepaliDatePicker({
                    dateFormat: 'YYYY-MM-DD',
                    ndpYear: true,
                    ndpMonth: true,
                    ndpYearCount: 15,
                    onSelect: function () { fromBs(true); }
                });
            }

            adInput.addEventListener('change', fromAd);
            adInput.addEventListener('input', fromAd);
            bsInput.addEventListener('input', function () { fromBs(false); });
            bsInput.addEventListener('change', function () { fromBs(true); });
            bsInput.addEventListener('blur', function () { fromBs(true); });

            // The stored AD date wins on load; an empty AD with a BS value (old input) fills the AD.
            if (adInput.value) { fromAd(); } else if (bsInput.value) { fromBs(true); }

            // form.js may clear the end date without firing events: convert again right before sending.
            if (adInput.form) {
                adInput.form.addEventListener('submit', function () { if (adInput.value) { bsInput.value = adToBs(adInput.value); } else { bsInput.value = ''; } });
            }
        });
    }

    function backfillList() {
        const url = window.APP && window.APP.intlBsSyncUrl;
        const rows = document.querySelectorAll('[data-intl-missing-bs]');
        if (!url || !rows.length || typeof window.NepaliFunctions === 'undefined') { return; }

        const map = {};
        rows.forEach(function (row) {
            [row.dataset.adStart, row.dataset.adEnd].forEach(function (ad) {
                if (ad && !map[ad]) { map[ad] = adToBs(ad); }
            });
        });
        Object.keys(map).forEach(function (ad) { if (!map[ad]) { delete map[ad]; } });
        if (!Object.keys(map).length) { return; }

        const token = document.querySelector('meta[name="csrf-token"]');
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' },
            body: JSON.stringify({ dates: map })
        }).catch(function (err) { console.error('Could not save BS dates:', err); });
    }

    ready(function () { initForm(); backfillList(); });
})();

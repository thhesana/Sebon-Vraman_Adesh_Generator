window.onload = function () {
    document.getElementById('printBtn')?.addEventListener('click', function () { window.print(); });

    var NEPALI_DIGITS = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];
    function nepaliDigits(text) { return String(text).replace(/[0-9]/g, function (d) { return NEPALI_DIGITS[d]; }); }

    // BS dates are rendered by the server in Nepali digits; only convert any it could not.
    setTimeout(function () {
        document.querySelectorAll('.nepali-date:not([data-bs-ready])').forEach(function (el) {
            var adDate = el.getAttribute('data-ad-date');
            if (adDate && typeof NepaliFunctions !== 'undefined') {
                try {
                    el.textContent = nepaliDigits(NepaliFunctions.AD2BS(adDate, "YYYY-MM-DD", "YYYY/MM/DD"));
                } catch (e) {
                    console.error("Date conversion error:", adDate, e);
                }
            }
        });
    }, 500);
};

{{-- Type c (Host / Sponsored Country): one checkbox per travel date, built by js/international/form.js. --}}
<div class="card mb-3 {{ ($visible ?? false) ? '' : 'd-none' }}" id="sponsoredBox">
    <div class="card-header">Host / Sponsored days</div>
    <div class="card-body">
        <p class="form-text mt-0">
            Tick each date covered by the host / sponsor: a ticked date pays a flat <strong>USD 25</strong> (USD 12.50 for the half last date),
            the other dates are paid as before. The last date counts as half a day.
        </p>
        <div id="sponsoredDays" class="sponsored-days" aria-live="polite">
            <span class="text-muted">Select the travel dates first.</span>
        </div>
        <div class="form-text" id="sponsoredSummary" aria-live="polite"></div>
    </div>
</div>

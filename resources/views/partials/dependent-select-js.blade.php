@push('scripts')
<script>
    // Shared dependent-select loader: fetches JSON options from the secure
    // dependent-select endpoints and rebuilds a <select>, preserving the
    // current selection when it still exists. On any failure the
    // server-rendered options are kept, and the server always re-validates.
    window.__optionsUrl = function (template, id) { return template.replace('__ID__', id); };
    window.__reloadOptions = async function (select, url, placeholder, labelFn) {
        if (!select || !url) return;
        const current = select.value;
        select.disabled = true;
        try {
            const response = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!response.ok) throw new Error('Request failed');
            const payload = await response.json();
            select.innerHTML = '';
            const ph = document.createElement('option');
            ph.value = '';
            ph.textContent = placeholder;
            select.appendChild(ph);
            (payload.data || []).forEach(function (item) {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = labelFn ? labelFn(item) : item.name;
                opt.dataset.university = item.university_id ?? '';
                if (String(item.id) === String(current)) opt.selected = true;
                select.appendChild(opt);
            });
        } catch (e) {
            // Keep server-rendered options; server-side validation is authoritative.
        }
        select.disabled = false;
    };
</script>
@endpush

(() => {
    const select = document.getElementById('staff-select');
    if (!select) return;
    const entries = Array.from(select.options).filter(o => o.value).map(o => ({id: o.value, label: o.textContent.trim().replace(/\s+/g, ' ')}));
    const input = document.createElement('input');
    input.type = 'text';
    input.id = 'staff-search';
    input.placeholder = 'Search staff name...';
    input.autocomplete = 'off';
    input.required = true;
    input.setAttribute('list', 'staff-search-options');
    const list = document.createElement('datalist');
    list.id = 'staff-search-options';
    for (const entry of entries) {
        const option = document.createElement('option');
        option.value = entry.label;
        list.append(option);
    }
    input.value = entries.find(entry => entry.id === select.value)?.label || '';
    function sync() {
        const match = entries.find(entry => entry.label === input.value.trim());
        select.value = match ? match.id : '';
        input.setCustomValidity(match || !input.value ? '' : 'Please select a staff member from the search suggestions.');
    }
    select.before(input, list);
    select.hidden = true;
    select.style.display = 'none';
    select.required = false;
    document.getElementById('staff-label').htmlFor = input.id;
    input.addEventListener('input', sync);
    input.addEventListener('change', sync);
    select.form.addEventListener('submit', event => {
        sync();
        if (!input.reportValidity() || !select.value) event.preventDefault();
    });
    sync();
})();

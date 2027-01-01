document.addEventListener('DOMContentLoaded', () => {
    const source = document.getElementById('usulanSource');
    const category = document.getElementById('usulanCategory');
    const subcategory = document.getElementById('usulanSubcategory');
    const form = document.getElementById('usulanBelanjaCreateForm');
    if (!source || !category || !subcategory || !form) return;

    const resetSelect = (select, text) => {
        select.replaceChildren(new Option(text, ''));
    };

    const categoryOptions = Array.from(category.querySelectorAll('option[data-source-ids]')).map((option) => ({
        value: option.value,
        text: option.text,
        sourceIds: option.dataset.sourceIds,
    }));
    const subcategoryOptions = Array.from(subcategory.querySelectorAll('option[data-source-id]')).map((option) => ({
        value: option.value,
        text: option.text,
        sourceId: option.dataset.sourceId,
        categoryId: option.dataset.categoryId,
    }));
    // Restore option templates after every filtered render.
    const renderCategories = (preferred = category.value) => {
        const sourceId = source.value;
        resetSelect(category, sourceId ? 'Pilih jenis kategori' : 'Pilih sumber dana terlebih dahulu');
        const availableCategoryIds = new Set(subcategoryOptions.filter((option) => option.sourceId === sourceId).map((option) => option.categoryId));
        categoryOptions.forEach((option) => {
            if (option.sourceIds.split(',').includes(sourceId) && availableCategoryIds.has(option.value)) category.add(new Option(option.text, option.value));
        });
        category.disabled = !sourceId || category.options.length < 2;
        if (preferred && Array.from(category.options).some((option) => option.value === preferred)) category.value = preferred;
        category.dispatchEvent(new Event('sync-searchable'));
        renderSubcategories();
    };
    const renderSubcategories = (preferred = subcategory.value) => {
        const sourceId = source.value;
        const categoryId = category.value;
        resetSelect(subcategory, categoryId ? 'Pilih subkategori RKBU' : 'Pilih jenis kategori terlebih dahulu');
        subcategoryOptions.forEach((option) => {
            if (option.sourceId === sourceId && option.categoryId === categoryId) subcategory.add(new Option(option.text, option.value));
        });
        subcategory.disabled = !sourceId || !categoryId || subcategory.options.length < 2;
        if (preferred && Array.from(subcategory.options).some((option) => option.value === preferred)) subcategory.value = preferred;
        subcategory.dispatchEvent(new Event('sync-searchable'));
        const submit = form.querySelector('[type="submit"]');
        if (submit) submit.disabled = subcategory.disabled;
    };

    source.addEventListener('change', () => renderCategories(''));
    category.addEventListener('change', () => renderSubcategories(''));
    renderCategories(category.value);
});

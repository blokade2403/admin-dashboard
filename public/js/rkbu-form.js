document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#rkbuBarjasForm, #rkbuModalAlkesForm, #rkbuModalKantorForm, #rkbuPersediaanForm, #rkbuModuleForm');
    if (!form) return;
    const $ = (selector) => form.querySelector(selector);
    const volume = $('.calc-volume');
    const coefficient = $('.calc-coefficient');
    const price = $('.calc-price');
    const useTax = $('#use-tax');
    const taxRate = $('.rb-tax-rate');
    const taxHeadingRate = $('.rb-tax-heading-rate');
    const quantityOutput = $('.calc-quantity');
    const totalOutput = $('.calc-total-field');
    const money = (value) => `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.max(0, value || 0))}`;
    const show = (selector, value) => { const el = document.querySelector(selector); if (el) el.textContent = value; };
    const setValid = (selector, valid, okLabel = 'Valid', pendingLabel = 'Perlu dilengkapi') => {
        const el = document.querySelector(selector); if (!el) return;
        el.textContent = valid ? okLabel : pendingLabel; el.classList.toggle('pending', !valid);
    };
    const updateTmt = () => {
        const tmt = $('[name="tmt_pegawai"]')?.value;
        const yearsField = $('[name="tahun_tmt"]');
        const monthsField = $('[name="bulan_tmt"]');
        if (!yearsField || !monthsField) return;
        if (!tmt) { yearsField.value = ''; monthsField.value = ''; return; }
        const [year, month] = tmt.split('-').map(Number);
        const today = new Date();
        let elapsed = Math.max(0, (today.getFullYear() - year) * 12 + (today.getMonth() + 1 - month));
        yearsField.value = String(Math.floor(elapsed / 12));
        monthsField.value = String(elapsed % 12);
    };
    const update = () => {
        if (form.id === 'rkbuModuleForm' && $('[name="nama_pegawai"]')) {
            updateTmt();
            const value = (name) => Math.max(0, Number($(`[name="${name}"]`)?.value || 0));
            const salary = value('gaji_pokok');
            const remuneration = value('remunerasi');
            const salaryCoefficient = value('koefisien_gaji');
            const remunerationCoefficient = value('koefisien_remunerasi');
            const months = value('bulan');
            const bpjsRate = value('bpjs_kesehatan') + value('bpjs_tk') + value('bpjs_jht');
            const baseSalary = salary * salaryCoefficient;
            const baseRemuneration = remuneration * remunerationCoefficient;
            const bpjs = baseSalary * bpjsRate / 100;
            const total = (baseSalary + baseRemuneration) * months + bpjs;
            const name = $('[name="nama_pegawai"]')?.value.trim() || 'Belum ada nama pegawai';
            show('#summary-name', name);
            show('#summary-placement', $('[name="jabatan"]')?.value.trim() || 'Jabatan belum diisi');
            show('#summary-priority', 'Estimasi berdasarkan bulan anggaran');
            show('#summary-quantity', `${new Intl.NumberFormat('id-ID').format(months)} Bulan`);
            show('#summary-price', money(baseSalary + baseRemuneration));
            show('#summary-subtotal', money((baseSalary + baseRemuneration) * months));
            show('#summary-tax-label', `BPJS (${bpjsRate}%)`);
            show('#summary-tax', `+ ${money(bpjs)}`);
            show('#summary-total', money(total));
            setValid('#complete-identity', Boolean(name !== 'Belum ada nama pegawai' && $('[name="sub_kategori_rkbu_id"]')?.value), 'Valid', 'Perlu Nama Pegawai');
            setValid('#complete-amount', Boolean(months > 0 && salaryCoefficient > 0 && remunerationCoefficient > 0), 'Valid', 'Perlu dilengkapi');
            show('#complete-files', 'Tidak diperlukan');
            return;
        }
        if (form.id === 'rkbuPersediaanForm') {
            const value = (name) => Math.max(0, Number($(`[name="${name}"]`)?.value || 0));
            const stock = value('stok');
            const average = value('rata_rata_pemakaian');
            const monthlyNeed = value('kebutuhan_per_bulan');
            const buffer = value('buffer');
            const previousOrder = value('pengadaan_sebelumnya');
            const annualNeed = average * monthlyNeed;
            const projectedStock = stock + previousOrder - annualNeed;
            const needWithBuffer = annualNeed + (average * buffer);
            const purchasePlan = Math.max(0, needWithBuffer - projectedStock);
            const setValue = (name, number) => { const field = $(`[name="${name}"]`); if (field) field.value = String(number); };
            setValue('proyeksi_sisa_stok', projectedStock);
            setValue('kebutuhan_tahun_x1', annualNeed);
            setValue('kebutuhan_plus_buffer', needWithBuffer);
            setValue('rencana_pengadaan_tahun_x1', purchasePlan);

            const unitPrice = Math.max(0, Number(price?.value || 0));
            const rate = useTax?.checked ? Math.max(0, Number(taxRate?.value || 0)) : 0;
            if (taxHeadingRate) taxHeadingRate.textContent = `${Number(taxRate?.value || 0)}%`;
            const subtotal = purchasePlan * unitPrice;
            const tax = subtotal * rate / 100;
            const total = subtotal + tax;
            const unitLabel = $('[name="satuan_1"]')?.value || 'Unit';
            if (quantityOutput) quantityOutput.value = new Intl.NumberFormat('id-ID').format(purchasePlan);
            if (totalOutput) totalOutput.value = money(total);
            show('#summary-name', $('[name="nama_barang"]')?.value.trim() || 'Belum ada nama komponen');
            show('#summary-placement', $('[name="penempatan"]')?.value.trim() || 'Unit instalasi belum dipilih');
            show('#summary-priority', $('[name="rating"]')?.value || 'Prioritas —');
            show('#summary-quantity', `${new Intl.NumberFormat('id-ID').format(purchasePlan)} ${unitLabel}`);
            show('#summary-price', money(unitPrice));
            show('#summary-subtotal', money(subtotal));
            show('#summary-tax-label', `PPN (${rate}%)`);
            show('#summary-tax', `+ ${money(tax)}`);
            show('#summary-total', money(total));
            show('.rb-tax-description', useTax?.checked ? `Aktif — nilai PPN ${money(tax)} ditambahkan ke Total Anggaran.` : 'Nonaktif — total anggaran belum termasuk PPN.');
            const name = $('[name="nama_barang"]')?.value.trim() || '';
            const category = $('[name="sub_kategori_rkbu_id"]')?.value;
            setValid('#complete-identity', Boolean(name && category), 'Valid', 'Perlu Nama Item');
            setValid('#complete-amount', Boolean($('[name="stok"]')?.value !== '' && unitPrice >= 0 && price?.value !== ''), 'Valid', 'Perlu dilengkapi');
            const attached = [1, 2, 3].filter((index) => form.querySelector(`[name="upload_file_${index}"]`)?.files?.length).length;
            show('#complete-files', `${attached} / 3 Berkas · opsional`);
            return;
        }
        const units = Math.max(0, Number(volume?.value || 0));
        const multiplier = Math.max(1, Number(coefficient?.value || 1));
        const unitPrice = Math.max(0, Number(price?.value || 0));
        const quantity = units * multiplier;
        const subtotal = quantity * unitPrice;
        const rate = useTax?.checked ? Math.max(0, Number(taxRate?.value || 0)) : 0;
        if (taxHeadingRate) taxHeadingRate.textContent = `${Number(taxRate?.value || 0)}%`;
        const tax = subtotal * rate / 100;
        const total = subtotal + tax;
        const unitLabel = $('[name="satuan_1"]')?.value || 'Unit';
        const multiplierLabel = $('[name="satuan_2"]')?.value || 'Tahun';
        const name = $('#barjas-name')?.value.trim() || $('[name="nama_barang"]')?.value.trim() || '';
        const placement = $('[name="penempatan"]')?.value.trim() || '';
        const rawPriority = form.querySelector('[name="rating"]:checked')?.value || $('[name="rating"]')?.value || '';
        const priority = ({ Tinggi: 'Prioritas 1', Sedang: 'Prioritas 2', Rendah: 'Prioritas 3' })[rawPriority] || rawPriority || 'Prioritas —';

        if (quantityOutput) quantityOutput.value = `${new Intl.NumberFormat('id-ID').format(quantity)} ${unitLabel} × ${new Intl.NumberFormat('id-ID').format(multiplier)} ${multiplierLabel} (${new Intl.NumberFormat('id-ID').format(quantity)})`;
        if (totalOutput) totalOutput.value = money(total);
        show('#summary-name', name || 'Belum ada nama komponen');
        show('#summary-placement', placement || 'Unit instalasi belum dipilih');
        show('#summary-priority', priority);
        show('#summary-quantity', `${new Intl.NumberFormat('id-ID').format(quantity)} ${unitLabel} × ${new Intl.NumberFormat('id-ID').format(multiplier)} ${multiplierLabel}`);
        show('#summary-price', money(unitPrice));
        show('#summary-subtotal', money(subtotal));
        show('#summary-tax-label', `PPN (${rate}%)`);
        show('#summary-tax', `+ ${money(tax)}`);
        show('#summary-total', money(total));
        show('.rb-tax-description', useTax?.checked ? `Aktif — nilai PPN ${money(tax)} ditambahkan ke Total Anggaran.` : 'Nonaktif — total anggaran belum termasuk PPN.');
        const category = $('[name="sub_kategori_rkbu_id"]')?.value;
        setValid('#complete-identity', Boolean(name && category), 'Valid', 'Perlu Nama Item');
        setValid('#complete-amount', Boolean(units > 0 && unitPrice >= 0 && price?.value !== ''), 'Valid', 'Perlu dilengkapi');
        const attached = [1, 2, 3].filter((index) => form.querySelector(`[name="upload_file_${index}"]`)?.files?.length).length;
        show('#complete-files', `${attached} / 3 Berkas · opsional`);
    };
    form.addEventListener('input', update);
    form.addEventListener('change', (event) => {
        if (event.target === useTax && taxRate) {
            const configuredRate = Array.from(taxRate.options).find((option) => Number(option.value) > 0);
            const noTaxRate = Array.from(taxRate.options).find((option) => Number(option.value) === 0);
            if (useTax.checked && Number(taxRate.value) === 0 && configuredRate) taxRate.value = configuredRate.value;
            if (!useTax.checked && noTaxRate) taxRate.value = noTaxRate.value;
        }
        update();
    });
    update();

    const dialog = document.getElementById('barjasCatalog') || document.getElementById('alkesCatalog') || document.getElementById('persediaanCatalog') || document.getElementById('modalKantorCatalog');
    document.querySelector('[data-open-catalog]')?.addEventListener('click', () => dialog?.showModal());
    document.addEventListener('input', (event) => {
        if (!event.target.matches('.rb-catalog-dialog #catalogSearch')) return;
        const search = event.target;
        const catalog = search.closest('.rb-catalog-dialog');
        const term = search.value.trim().toLocaleLowerCase();
        catalog?.querySelectorAll('.rb-catalog-item').forEach((item) => {
            const searchableText = `${item.dataset.componentName || ''} ${item.textContent || ''}`.toLocaleLowerCase();
            const matches = searchableText.includes(term);
            item.hidden = !matches;
            item.style.display = matches ? '' : 'none';
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.target.matches('.rb-catalog-dialog #catalogSearch') && event.key === 'Enter') event.preventDefault();
    });
    document.addEventListener('submit', (event) => {
        if (event.target.matches('.rb-catalog-dialog form[method="dialog"]') && !event.submitter?.hasAttribute('aria-label')) {
            event.preventDefault();
        }
    });
    dialog?.querySelectorAll('.rb-catalog-item').forEach((item) => item.addEventListener('click', () => {
        const name = form.querySelector('[name="nama_barang"]'); if (name) name.value = item.dataset.componentName || '';
        const unit = form.querySelector('[name="satuan_1"]');
        if (unit && item.dataset.componentUnit) {
            const existing = Array.from(unit.options).find((option) => option.value === item.dataset.componentUnit);
            if (!existing) unit.add(new Option(item.dataset.componentUnit, item.dataset.componentUnit));
            unit.value = item.dataset.componentUnit;
            unit.dispatchEvent(new Event('change', { bubbles: true }));
        }
        const componentPrice = form.querySelector('.calc-price');
        if (componentPrice && item.dataset.componentPrice) componentPrice.value = Math.round(Number(item.dataset.componentPrice));
        dialog.close(); update();
    }));
    form.querySelectorAll('input[type="file"][name^="upload_file_"]').forEach((input) => input.addEventListener('change', () => {
        const label = input.closest('.rb-upload-card')?.querySelector('[data-file-name]');
        if (label) label.textContent = input.files?.[0]?.name || 'Belum ada berkas dipilih';
        update();
    }));
});

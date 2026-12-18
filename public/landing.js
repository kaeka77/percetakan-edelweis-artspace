const estimateData = JSON.parse(document.querySelector('#estimate-data').textContent);
const categorySelect = document.querySelector('#estimate-category');
const itemSelect = document.querySelector('#estimate-product');
const quantityInput = document.querySelector('#estimate-quantity');
const designSelect = document.querySelector('#estimate-design');
const specFields = document.querySelector('#estimate-specs');
const noteInput = document.querySelector('#estimate-note');
const submitButton = document.querySelector('#estimate-submit');
const summary = Object.fromEntries(['category', 'product', 'rate', 'qty', 'design', 'discount', 'total']
    .map(name => [name, document.querySelector(`#estimate-summary-${name}`)]));

const formatter = new Intl.NumberFormat('id-ID');
const rupiah = amount => `Rp ${formatter.format(amount)}`;
const priceLabel = product => product.unit === 'quote'
    ? 'Minta penawaran'
    : `${rupiah(product.rate)}${product.unit === 'area' ? ' / m²' : ''}`;
const currentProduct = () => estimateData.products.find(product => product.slug === itemSelect.value);
const validNumber = (value, minimum) => Number.isInteger(value) && value >= minimum && value <= 10000;

function buildOptions(select, options) {
    select.replaceChildren(...options.map(([label, value]) => new Option(label, value)));
}

function renderSpecs(product, saved) {
    specFields.replaceChildren();
    const fields = product?.fields ?? [];
    specFields.hidden = fields.length === 0;
    for (const field of fields) {
        const label = document.createElement('label');
        label.className = 'field';
        const title = document.createElement('span');
        title.textContent = field.label;
        const numeric = field.type === 'dimension';
        const control = document.createElement(numeric ? 'input' : 'select');
        control.name = `specs[${field.key}]`;
        control.required = true;
        if (numeric) {
            control.type = 'number';
            control.step = '1';
            control.min = '1';
            control.max = '10000';
            control.value = saved?.[field.key] ?? '100';
        } else {
            buildOptions(control, field.options.map(option => [option, option]));
            if (field.options.includes(saved?.[field.key])) {
                control.value = saved[field.key];
            }
        }
        label.append(title, control);
        specFields.append(label);
    }
}

function renderProduct(product, savedSpecs = null, keepDesign = false) {
    const previousDesign = designSelect.value;
    const minimum = product?.minimum_quantity ?? 1;
    quantityInput.min = String(minimum);
    if (Number(quantityInput.value) < minimum) {
        quantityInput.value = String(minimum);
    }

    const options = [[product?.category === 'desain' ? 'Paket jasa desain' : 'Sudah Punya File Siap Cetak (+Rp 0)', '0']];
    if (product?.design_fee) {
        options.push([`Minta Dibuatkan Desain (+${rupiah(product.design_fee)})`, '1']);
    }
    buildOptions(designSelect, options);
    if (keepDesign && product?.design_fee && previousDesign === '1') {
        designSelect.value = '1';
    }
    noteInput.required = product?.category === 'desain';
    submitButton.disabled = !product;
    renderSpecs(product, savedSpecs);
    updateEstimate();
}

function renderCategory(savedItem = null, savedSpecs = null, keepDesign = false) {
    const products = estimateData.products.filter(product => product.category === categorySelect.value);
    buildOptions(itemSelect, products.map(product => [`${product.name} (${priceLabel(product)})`, product.slug]));
    if (products.some(product => product.slug === savedItem)) {
        itemSelect.value = savedItem;
    }
    renderProduct(currentProduct(), savedSpecs, keepDesign);
}

function updateEstimate() {
    const product = currentProduct();
    const quantity = Number(quantityInput.value);
    summary.category.textContent = categorySelect.selectedOptions[0]?.textContent ?? '—';
    summary.product.textContent = product?.name ?? '—';
    summary.rate.textContent = product ? priceLabel(product) : '—';
    summary.qty.textContent = quantity ? `${quantity} unit` : '—';

    const designFee = designSelect.value === '1' ? product?.design_fee ?? 0 : 0;
    const discountPercent = product?.bulk_discount ? (quantity >= 50 ? 15 : quantity >= 20 ? 10 : 0) : 0;
    let subtotal = null;
    if (product && product.unit !== 'quote' && validNumber(quantity, product.minimum_quantity)) {
        const values = Object.fromEntries(Array.from(specFields.querySelectorAll('input, select'))
            .map(control => [control.name.slice(6, -1), control.value]));
        const optionFee = product.fields.reduce((total, field) => total + (field.option_rates?.[values[field.key]] ?? 0), 0);

        if (product.unit === 'unit') {
            subtotal = (product.rate + optionFee) * quantity;
        } else if (validNumber(Number(values.width), 1) && validNumber(Number(values.height), 1)) {
            subtotal = Math.ceil(product.rate * Number(values.width) * Number(values.height) * quantity / 10000) + optionFee * quantity;
        }
    }

    const discount = subtotal === null ? 0 : Math.floor(subtotal * discountPercent / 100);
    summary.design.textContent = rupiah(designFee);
    summary.discount.textContent = `- ${rupiah(discount)} (${subtotal === null ? 0 : discountPercent}%)`;
    summary.total.textContent = subtotal === null
        ? (product?.unit === 'quote' ? 'Minta penawaran' : '—')
        : rupiah(subtotal - discount + designFee);
}

categorySelect.addEventListener('change', () => renderCategory());
itemSelect.addEventListener('change', () => renderProduct(currentProduct()));
for (const field of [quantityInput, designSelect, specFields]) {
    field.addEventListener('input', updateEstimate);
    field.addEventListener('change', updateEstimate);
}
document.querySelectorAll('[data-estimate-category]').forEach(link => {
    link.addEventListener('click', () => {
        categorySelect.value = link.dataset.estimateCategory;
        renderCategory();
    });
});
renderCategory(estimateData.selected, estimateData.specs, true);

const filters = document.querySelector('.landing-filters');
filters.hidden = false;
filters.addEventListener('click', event => {
    const button = event.target.closest('[data-portfolio-filter]');
    if (!button) {
        return;
    }
    const category = button.dataset.portfolioFilter;
    for (const filter of filters.querySelectorAll('[data-portfolio-filter]')) {
        filter.setAttribute('aria-pressed', String(filter === button));
    }
    for (const card of document.querySelectorAll('[data-portfolio-category]')) {
        card.hidden = category !== 'all' && card.dataset.portfolioCategory !== category;
    }
});

document.querySelectorAll('.landing-mobile-nav nav a').forEach(link => {
    link.addEventListener('click', () => {
        link.closest('details').open = false;
    });
});

if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const initialSection = document.getElementById(location.hash.slice(1))?.closest('.landing-section');
    // Keep content that's already on screen, or opened by a direct link, visible.
    const belowViewport = [...document.querySelectorAll('[data-scroll-reveal]')].filter(block =>
        !initialSection?.contains(block) && block.getBoundingClientRect().top >= window.innerHeight + 24
    );

    const reveal = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.replace('is-scroll-pending', 'is-scroll-revealed');
                reveal.unobserve(entry.target);
            }
        }
    }, { rootMargin: '0px 0px -24px 0px' });

    for (const block of belowViewport) {
        block.classList.add('is-scroll-pending');
        reveal.observe(block);
    }
}

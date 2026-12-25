'use strict';

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

const intakeForm = document.querySelector('[data-intake-form]');
if (intakeForm) {
    const lines = intakeForm.querySelector('[data-intake-lines]');
    const template = intakeForm.querySelector('[data-line-template]');
    const empty = intakeForm.querySelector('[data-intake-empty]');
    const count = intakeForm.querySelector('[data-line-count]');
    const total = intakeForm.querySelector('[data-line-total]');
    let nextIndex = lines.children.length;

    function refreshTotals() {
        let cents = 0n;
        const rows = [...lines.querySelectorAll('[data-intake-line]')];
        rows.forEach((line, index) => {
            line.querySelector('[data-intake-label]').textContent = 'Thiết bị ' + (index + 1);
            const price = line.querySelector('[data-line-price]').value;
            if (/^\d{1,13}(?:\.\d{1,2})?$/.test(price)) {
                const [whole, fraction = ''] = price.split('.');
                cents += BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
            }
        });
        const fraction = cents % 100n;
        const decimal = fraction === 0n ? '' : ',' + String(fraction).padStart(2, '0');
        total.textContent = (cents / 100n).toLocaleString('vi-VN') + decimal + ' ₫';
        count.textContent = rows.length + ' thiết bị';
        empty.hidden = rows.length !== 0;
    }

    intakeForm.querySelector('[data-add-line]').addEventListener('click', () => {
        const fragment = template.content.cloneNode(true);
        for (const field of fragment.querySelectorAll('[name], [id], [for]')) {
            for (const attribute of ['name', 'id', 'for']) {
                if (field.hasAttribute(attribute)) {
                    field.setAttribute(attribute, field.getAttribute(attribute).replace('__ROW__', String(nextIndex)));
                }
            }
        }
        const first = fragment.querySelector('input');
        lines.append(fragment);
        nextIndex++;
        refreshTotals();
        first.focus();
    });

    lines.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-line]');
        if (button) {
            button.closest('[data-intake-line]').remove();
            refreshTotals();
            intakeForm.querySelector('[data-add-line]').focus();
        }
    });
    lines.addEventListener('input', refreshTotals);
    refreshTotals();
}

'use strict';

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.loanConfirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

for (const select of document.querySelectorAll('[data-loan-condition]')) {
    const note = select.closest('fieldset').querySelector('[data-loan-inspection-note]');
    const update = () => { note.required = select.value === 'HU_HONG'; };
    select.addEventListener('change', update);
    update();
}

const loanForm = document.querySelector('[data-loan-form]');
if (loanForm) {
    const selection = loanForm.querySelector('[data-selection]');
    const count = loanForm.querySelector('[data-selection-count]');
    const empty = loanForm.querySelector('[data-selection-empty]');
    const results = loanForm.querySelector('[data-picker-results]');
    const search = loanForm.querySelector('[data-picker-search]');
    const message = loanForm.querySelector('[data-picker-message]');
    const pages = loanForm.querySelector('[data-picker-pages]');
    const previous = pages.querySelector('[data-picker-prev]');
    const next = pages.querySelector('[data-picker-next]');
    const indicator = pages.querySelector('[data-picker-page]');
    let pageNumber = 1;
    let rows = [];
    let activeRequest = null;

    function text(tag, value, className = '') {
        const element = document.createElement(tag);
        element.textContent = value;
        element.className = className;
        return element;
    }

    function dueLabel(value) {
        const [date, time] = value.split(' ');
        return 'Dự kiến sẵn sàng sau ' + date.split('-').reverse().join('/') + ' ' + time.slice(0, 5);
    }

    function isSelected(id) {
        return [...selection.children].some((item) => item.dataset.selectionId === String(id));
    }

    function refreshSelection() {
        const size = selection.children.length;
        count.textContent = '(' + size + ')';
        empty.hidden = size > 0;
        renderPicker();
    }

    function appendSelection(item) {
        if (isSelected(item.MaThietBi)) {
            return;
        }
        const row = document.createElement('li');
        row.className = 'loan-picker-row';
        row.dataset.selectionId = String(item.MaThietBi);
        const details = text('div', '', 'flex-grow-1');
        details.append(
            text('strong', item.TenThietBi, 'd-block text-break'),
            text('span', item.MaQuanLy + ' · ' + item.KyHieuPhong, 'small text-secondary')
        );
        if (item.TraDuKien) {
            details.append(text('span', dueLabel(item.TraDuKien), 'd-block small text-secondary'));
        }
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'devices[]';
        hidden.value = item.MaThietBi;
        const button = text('button', 'Bỏ chọn', 'btn btn-sm btn-outline-secondary flex-shrink-0');
        button.type = 'button';
        button.dataset.removeDevice = '';
        row.append(details, hidden, button);
        selection.append(row);
        refreshSelection();
        button.focus();
    }

    function renderPicker() {
        results.replaceChildren();
        for (const item of rows) {
            const row = document.createElement('li');
            row.className = 'loan-picker-row';
            if (item.HinhAnh) {
                const image = document.createElement('img');
                const url = new URL(loanForm.dataset.imageUrl, location.href);
                url.searchParams.set('id', item.MaThietBi);
                image.src = url;
                image.alt = '';
                image.width = 44;
                image.height = 44;
                image.className = 'inventory-thumb';
                row.append(image);
            } else {
                const icon = text('span', '', 'inventory-thumb inventory-placeholder');
                icon.setAttribute('aria-hidden', 'true');
                icon.append(text('i', '', 'bi bi-box-seam'));
                row.append(icon);
            }
            const details = text('div', '', 'flex-grow-1');
            details.append(
                text('strong', item.TenThietBi, 'd-block text-break'),
                text('span', item.MaQuanLy + ' · ' + item.TenLoai + ' · ' + item.KyHieuPhong + ' · ' + item.TenPhong,
                    'd-block small text-secondary')
            );
            if (item.TraDuKien) {
                details.append(text('span', dueLabel(item.TraDuKien), 'd-block small text-secondary'));
            }
            const added = isSelected(item.MaThietBi);
            const button = text('button', added ? 'Đã chọn' : 'Chọn', 'btn btn-sm btn-outline-primary flex-shrink-0');
            button.type = 'button';
            button.disabled = added;
            button.setAttribute('aria-label', (added ? 'Đã chọn ' : 'Chọn ') + item.TenThietBi);
            button.addEventListener('click', () => appendSelection(item));
            row.append(details, button);
            results.append(row);
        }
    }

    async function loadPicker(targetPage) {
        activeRequest?.abort();
        const controller = new AbortController();
        activeRequest = controller;
        const url = new URL(loanForm.dataset.pickerUrl, location.href);
        url.searchParams.set('q', search.value.trim());
        url.searchParams.set('page', String(targetPage));
        message.textContent = 'Đang tải thiết bị…';
        pages.hidden = true;
        rows = [];
        renderPicker();
        try {
            const response = await fetch(url, { signal: controller.signal });
            if (!response.ok || response.redirected) {
                throw new Error('Không thể tải danh sách thiết bị.');
            }
            const data = await response.json();
            if (activeRequest !== controller) {
                return;
            }
            rows = data.rows;
            pageNumber = data.page;
            message.textContent = data.total === 0 ? 'Không có thiết bị đủ điều kiện phù hợp.' : data.total + ' thiết bị phù hợp';
            pages.hidden = data.pages <= 1;
            previous.disabled = pageNumber <= 1;
            next.disabled = pageNumber >= data.pages;
            indicator.textContent = pageNumber + ' / ' + data.pages;
            renderPicker();
        } catch {
            if (activeRequest === controller && !controller.signal.aborted) {
                message.textContent = 'Không tải được thiết bị. Vui lòng thử lại.';
            }
        }
    }

    selection.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-device]');
        if (button) {
            button.closest('[data-selection-id]').remove();
            refreshSelection();
            search.focus();
        }
    });
    loanForm.querySelector('[data-picker-submit]').addEventListener('click', () => loadPicker(1));
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            loadPicker(1);
        }
    });
    previous.addEventListener('click', () => loadPicker(pageNumber - 1));
    next.addEventListener('click', () => loadPicker(pageNumber + 1));
    loanForm.addEventListener('submit', (event) => {
        if (selection.children.length === 0) {
            event.preventDefault();
            empty.textContent = 'Vui lòng chọn ít nhất một thiết bị.';
            search.focus();
        }
    });
    loadPicker(1);
}

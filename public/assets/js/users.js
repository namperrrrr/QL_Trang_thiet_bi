'use strict';

const confirmation = document.getElementById('users-confirm');

if (confirmation) {
    const modal = new bootstrap.Modal(confirmation);
    const title = confirmation.querySelector('.modal-title');
    const summary = confirmation.querySelector('[data-confirm-summary]');
    const submit = confirmation.querySelector('[data-confirm-submit]');
    let pendingForm = null;
    let pendingButton = null;
    let confirmedForm = null;

    for (const form of document.querySelectorAll('form[data-confirm]')) {
        form.addEventListener('submit', (event) => {
            if (confirmedForm === form) {
                confirmedForm = null;
                return;
            }

            event.preventDefault();
            pendingForm = form;
            pendingButton = event.submitter;
            title.textContent = form.dataset.actionLabel;
            summary.textContent = 'Xác nhận thao tác với tài khoản “' + form.dataset.user + '”.';
            modal.show(pendingButton);
        });
    }

    submit.addEventListener('click', () => {
        if (pendingForm) {
            confirmedForm = pendingForm;
            pendingForm.requestSubmit();
        }
    });

    confirmation.addEventListener('hidden.bs.modal', () => {
        pendingButton?.focus();
        pendingButton = null;
        pendingForm = null;
    });
}

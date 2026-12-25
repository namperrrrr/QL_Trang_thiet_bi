'use strict';

const passwordToggle = document.querySelector('[data-password-toggle]');
const passwordInput = document.getElementById('password');
const passwordIcon = passwordToggle.querySelector('i');

passwordToggle.addEventListener('click', () => {
    const showPassword = passwordInput.type === 'password';
    passwordInput.type = showPassword ? 'text' : 'password';
    passwordToggle.setAttribute('aria-pressed', String(showPassword));
    passwordIcon.classList.toggle('bi-eye', !showPassword);
    passwordIcon.classList.toggle('bi-eye-slash', showPassword);
});

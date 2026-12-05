// Підтвердження небезпечних дій. Це зручність для користувача, а не захист:
// справжній захист від підробленого запиту дає CSRF-токен на сервері.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm) {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    }
});
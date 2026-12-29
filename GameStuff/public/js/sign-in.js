// Shared by the sign-in pages, loaded after their forms. A checked field has its message in data-error and shows it in #<field id>Error.
function showFieldError(input, message) {
    document.getElementById(`${input.id}Error`).textContent = message;
    input.setAttribute('aria-invalid', String(message !== ''));
}

function checkField(input) {
    const message = input.validity.customError ? input.validationMessage : input.dataset.error;
    showFieldError(input, input.validity.valid ? '' : message);
    return input.validity.valid;
}

// Shows what is wrong and moves the focus to the first wrong field
function checkForm(form) {
    const wrong = [...form.querySelectorAll('[data-error]:enabled')].filter((input) => !checkField(input));
    wrong[0]?.focus();
    return !wrong.length;
}

// Disables the button and counts down to the time (in ms) when a new code may be requested
function waitToResend(button, until) {
    const left = Math.ceil((until - Date.now()) / 1000);
    button.disabled = left > 0;
    button.textContent = left > 0 ? `Resend in ${left}s` : 'Resend code';
    if (left > 0) setTimeout(waitToResend, 1000, button, until);
}

const codeInput = document.getElementById('code');
codeInput?.addEventListener('input', () => {
    codeInput.value = codeInput.value.replace(/\D/g, '');
    if (codeInput.value.length === 6) codeInput.form.requestSubmit();
});

document.querySelectorAll('[data-error]').forEach((input) => {
    input.addEventListener('blur', () => checkField(input));
    input.addEventListener('input', () => {
        if (input.validity.valid) checkField(input);
    });
});

// Keep the focus until the click: the blur message would move the button away from the pointer
document.querySelector('main').addEventListener('mousedown', (e) => {
    if (e.target.closest('a, button, label')) e.preventDefault();
});

document.querySelectorAll('[data-reveals]').forEach((button) => {
    const input = document.getElementById(button.dataset.reveals);
    button.addEventListener('click', () => {
        const hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        button.textContent = hidden ? 'Hide' : 'Show';
    });
});

document.querySelectorAll('main form').forEach((form) => {
    let sent = null; // the button that sent the form, and its text

    form.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const button = e.submitter ?? form.querySelector('[type=submit]');
        if (sent || !checkForm(form)) {
            e.preventDefault();
            return;
        }
        sent = { button, text: button.textContent };
        button.disabled = true;
        button.textContent = button.dataset.busy;
    });

    // The Back button can restore the page as it was while sending
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted || !sent) return;
        sent.button.disabled = false;
        sent.button.textContent = sent.text;
        sent = null;
    });
});

// Makes text from users safe inside HTML and quoted attributes. It does not make a link safe (javascript:).
function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"'`]/g, (char) => `&#${char.charCodeAt(0)};`);
}

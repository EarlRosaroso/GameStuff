// The watch buttons on item cards and item pages, see components/watch-button
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches('.watch-form')) return;
    event.preventDefault();

    const { value } = form.elements.watch;
    const body = new FormData(form);
    body.set('watch', value);

    try {
        const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body });
        if (!response.ok) throw new Error(`Status ${response.status}`);
    } catch (error) {
        console.error('Failed to change the watchlist:', error);
        alert('Could not change your watchlist. Reload the page and try again.');
        return;
    }

    // One page can show the same item more than once
    document.querySelectorAll('.watch-form').forEach((other) => {
        if (other.action === form.action) other.elements.watch.value = value === '1' ? '0' : '1';
    });
});

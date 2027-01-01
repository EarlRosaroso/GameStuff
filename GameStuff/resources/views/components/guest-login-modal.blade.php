{{-- The item cards call showGuestLoginModal(), so a page that shows them to guests needs this --}}
<x-modal id="guestLoginModal" title="Sign in required">
    <p>You need to be logged in to view auctions, bid on auctions, and interact with other members of the community.</p>
    <div class="modal-buttons">
        <a href="{{ route('login') }}" class="modal-btn primary">Sign in</a>
        <a href="{{ route('register') }}" class="modal-btn secondary">Create account</a>
        <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
    </div>
</x-modal>
<script>
    function showGuestLoginModal() {
        document.getElementById('guestLoginModal').showModal();
    }
</script>

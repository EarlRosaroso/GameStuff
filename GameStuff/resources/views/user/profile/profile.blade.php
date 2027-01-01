@php($isOwner = auth()->id() === $user->id)
<x-layout title="Profile - GameStuff">
    <div class="profile">
        <header @class(['balance calm stats', 'long-name' => Str::length($user->username) > 14])>
            <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9c0-4 3-6 7-6s7 2 7 6"/></svg>
            <x-seller-rating :seller="$user"><h1>{{ $user->username }}</h1></x-seller-rating>
            @if (!$isOwner && auth()->check())
                <div class="button-row">
                    <a href="{{ route('user.message', $user->id) }}" class="btn primary">Message</a>
                    <a href="{{ route('reports.create.user', ['reported_user_id' => $user->id]) }}" class="btn risky">Report user</a>
                </div>
            @endif
        </header>

        @if ($isOwner)
            <x-section-tabs label="Profile sections" :tabs="['view' => ['View profile', null], 'edit' => ['Edit profile', null], 'settings' => ['Account settings', null]]" />
        @endif

        @foreach (array_unique(array_filter([session('status'), session('success')])) as $message)
            <p class="notice" role="status">{{ $message }}</p>
        @endforeach
        @if (session('error') || $errors->any())
            <div class="notice error" role="alert">
                @foreach (array_unique(array_filter([session('error'), ...$errors->all()])) as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif

        <section id="view" class="listing-section active">
            <dl class="totals">
                <div>
                    <dt>Profile code</dt>
                    <dd>{{ $profile->profile_code ?? 'No profile code' }}</dd>
                </div>
                <div>
                    <dt>Steam profile</dt>
                    <dd>
                        @if ($user->steam_id)
                            <a href="https://steamcommunity.com/profiles/{{ $user->steam_id }}" target="_blank">View Steam profile</a>
                        @else
                            Not linked
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Location</dt>
                    <dd>{{ $profile->location ?? 'No location set' }}</dd>
                </div>
            </dl>
            <div class="panel">
                <h2>Bio</h2>
                <p class="bio">{{ $profile->bio ?? 'No bio yet' }}</p>
            </div>
            <div class="listing-header"><h2 class="section-title">Listings</h2></div>
            <div class="items-grid">
                @forelse ($listings as $item)
                    <x-item-card :item="$item" />
                @empty
                    <div class="empty-state">
                        <h3>No items listed</h3>
                        <p>{{ $isOwner ? 'You have' : $user->username . ' has' }} nothing on sale right now.</p>
                    </div>
                @endforelse
            </div>
        </section>

        @if ($isOwner)
            <section id="edit" class="listing-section">
                <form class="panel" method="POST" action="{{ route('user.profile.update') }}" id="editProfileForm" enctype="multipart/form-data" novalidate>
                    @csrf
                    <h2>Edit profile</h2>
                    <div>
                        <label class="filter-label" for="profile_picture">Profile picture</label>
                        <input type="file" class="filter-input" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/gif"
                            aria-describedby="pictureHint profile_pictureError">
                        <p class="muted" id="pictureHint">Accepted: JPG, PNG, GIF (Max 5MB)</p>
                        <p class="form-errors" id="profile_pictureError" role="alert"></p>
                        <img id="picturePreview" alt="New image preview" hidden>
                        @if ($profile?->profile_picture)
                            <button type="button" class="btn risky" onclick="document.getElementById('removePictureModal').showModal()">Remove picture</button>
                        @endif
                    </div>
                    <div>
                        <label class="filter-label" for="bio">Bio</label>
                        <textarea class="filter-input" id="bio" name="bio" rows="4" placeholder="Tell us about yourself...">{{ old('bio', $profile->bio ?? '') }}</textarea>
                    </div>
                    <div>
                        <label class="filter-label" for="location">Location</label>
                        <input type="text" class="filter-input" id="location" name="location" value="{{ old('location', $profile->location ?? '') }}" placeholder="Enter your location">
                    </div>
                    <div class="button-row">
                        <button type="submit" class="btn primary" data-busy="Processing..." autocomplete="off">Save profile</button>
                        <button type="reset" class="btn">Cancel</button>
                    </div>
                    <p id="cancelStatus" role="status"></p>
                </form>
            </section>

            <section id="settings" class="listing-section">
                <h2>Account settings</h2>
                <div class="columns">
                    @php($passwordTitle = $user->needs_password ? 'Set password' : 'Change password')
                    @php($forms = [
                        ['Change email', 'account.change-email', 'Update email', [
                            ['new_email', 'new_email', 'email', 'New email', 'email', 'Please enter a valid email address'],
                            ['new_email_confirmation', 'new_email_confirmation', 'email', 'Confirm new email', 'email', 'Please confirm your email address'],
                            ...($user->hasSteamEmail() ? [] : [['current_password_email', 'current_password', 'password', 'Current password', 'current-password', 'Please enter your current password']]),
                        ]],
                        [$passwordTitle, 'account.change-password', $passwordTitle, [
                            ...($user->needs_password || $user->canResetPassword() ? [] : [['current_password', 'current_password', 'password', 'Current password', 'current-password', 'Please enter your current password']]),
                            ['new_password', 'new_password', 'password', 'New password', 'new-password', 'Please enter a new password (minimum 8 characters)'],
                            ['new_password_confirmation', 'new_password_confirmation', 'password', 'Confirm new password', 'new-password', 'Please confirm your new password'],
                        ]],
                    ])
                    @foreach ($forms as [$title, $route, $button, $fields])
                        <form class="panel" method="POST" action="{{ route($route) }}" novalidate>
                            @csrf
                            <h3>{{ $title }}</h3>
                            @if ($route === 'account.change-email')
                                <p>Current email: <x-masked-email :email="$user->email" /></p>
                            @endif
                            @foreach ($fields as [$id, $name, $type, $label, $autocomplete, $error])
                                <div>
                                    <label class="filter-label" for="{{ $id }}">{{ $label }}</label>
                                    <input type="{{ $type }}" class="filter-input" id="{{ $id }}" name="{{ $name }}" autocomplete="{{ $autocomplete }}"
                                        required @if ($id === 'new_password') minlength="8" @endif aria-describedby="{{ $id }}Error" data-error="{{ $error }}">
                                    <p class="form-errors" id="{{ $id }}Error"></p>
                                </div>
                            @endforeach
                            <button type="submit" class="btn primary" data-busy="Processing..." autocomplete="off">{{ $button }}</button>
                        </form>
                    @endforeach

                    <div class="panel">
                        <h3>Two-factor authentication</h3>
                        @if ($user->two_factor_enabled)
                            <p>Two-factor authentication is <strong>enabled</strong>.</p>
                            <p>Your account is protected with email-based two-factor authentication. Verification codes are sent to: <x-masked-email :email="$user->two_factor_email" /></p>
                            <details>
                                <summary>Manage recovery codes</summary>
                                <form class="stack" method="POST" action="{{ route('two-factor.recovery-codes') }}">
                                    @csrf
                                    @if ($user->two_factor_recovery_codes)
                                        <p>Save these codes in a secure place. Each code can be used once if you can't access your email.</p>
                                        <ul class="tags">
                                            @foreach ($user->two_factor_recovery_codes as $code)
                                                <li><code>{{ $code }}</code></li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p>No recovery codes generated yet. Generate new codes below.</p>
                                    @endif
                                    <button type="submit" class="btn" data-busy="Processing..." autocomplete="off">Generate new codes</button>
                                </form>
                            </details>
                            <form class="danger" method="POST" action="{{ route('two-factor.disable') }}" novalidate>
                                @csrf
                                @method('DELETE')
                                <div>
                                    <label class="filter-label" for="disable_password">Current password to disable 2FA</label>
                                    <input type="password" class="filter-input" id="disable_password" name="password" autocomplete="current-password"
                                        required aria-describedby="disable_passwordError" data-error="Please enter your current password to disable 2FA">
                                    <p class="form-errors" id="disable_passwordError"></p>
                                </div>
                                <button type="submit" class="btn risky" data-busy="Processing..." autocomplete="off">Disable two-factor authentication</button>
                            </form>
                        @else
                            <p>Two-factor authentication is <strong>disabled</strong>.</p>
                            <p>Two-factor authentication adds an extra layer of security to your account by requiring a verification code sent to your email when signing in. This prevents unauthorized access even if your password is compromised.</p>
                            <a href="{{ route('two-factor.setup') }}" class="btn primary">Set up two-factor authentication</a>
                        @endif
                    </div>

                    <div class="panel">
                        <h3>Steam account</h3>
                        @if ($user->steam_id)
                            <p>Steam account linked. Steam ID: {{ $user->steam_id }}</p>
                            <a href="https://steamcommunity.com/profiles/{{ $user->steam_id }}" target="_blank" class="btn">View Steam profile</a>
                        @else
                            <p>Link your Steam account to access inventory features</p>
                            <a href="{{ route('steam.login') }}" class="btn primary">Link Steam account</a>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    </div>

    @guest
        <x-guest-login-modal />
    @endguest

    @if ($isOwner)
        @if ($profile?->profile_picture)
            <x-modal id="removePictureModal" title="Remove your profile picture?">
                <p>This cannot be undone. Any unsaved changes to your profile will be lost.</p>
                <form class="modal-buttons" method="POST" action="{{ route('user.profile.remove-picture') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="modal-btn primary" data-busy="Removing..." autocomplete="off">Remove picture</button>
                    <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
                </form>
            </x-modal>
        @endif

        <script src="{{ asset('js/sign-in.js') }}"></script>
        <script>
            const picture = document.getElementById('profile_picture');
            const preview = document.getElementById('picturePreview');
            const cancelStatus = document.getElementById('cancelStatus');
            const editForm = document.getElementById('editProfileForm');

            picture.addEventListener('change', () => {
                const file = picture.files[0];
                let problem = '';
                if (file?.size > 5 * 1024 * 1024) problem = 'File size must be less than 5MB';
                else if (file && !picture.accept.split(',').includes(file.type)) problem = 'Please select a valid image file (JPG, PNG, GIF)';
                if (problem) picture.value = '';
                showFieldError(picture, problem);
                preview.hidden = !file || problem !== '';
                if (!preview.hidden) preview.src = URL.createObjectURL(file);
            });

            editForm.addEventListener('input', () => { cancelStatus.textContent = ''; });
            editForm.addEventListener('reset', () => {
                preview.hidden = true;
                showFieldError(picture, '');
                cancelStatus.textContent = 'Changes cancelled. Form has been reset to original values.';
            });
            @if ($user->canResetPassword())
                document.querySelector('[data-section="settings"]').click();
            @endif
        </script>
    @endif
</x-layout>

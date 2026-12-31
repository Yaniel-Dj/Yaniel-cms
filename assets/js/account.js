(() => {
    'use strict';

    const initCountdown = () => {
        const countdown = document.getElementById('countdown-cuenta');
        if (!countdown) return;

        const deadline = Number(countdown.dataset.deadlineMs || 0);
        let timer = null;

        if (!Number.isFinite(deadline) || deadline <= 0) {
            countdown.textContent = '?';
            return;
        }

        const updateCountdown = () => {
            const distance = deadline - Date.now();

            if (distance <= 0) {
                countdown.textContent = 'Cerrando la rifa y sorteando al ganador…';
                if (timer !== null) window.clearInterval(timer);

                // Reload invokes the server-side finalizer; retry after a short delay
                // if a temporary database problem prevents the raffle from closing.
                const attemptKey = `yaniel-raffle-finalize-${deadline}`;
                let lastAttempt = 0;
                try {
                    lastAttempt = Number(window.sessionStorage.getItem(attemptKey) || 0);
                } catch (_) {
                    lastAttempt = 0;
                }
                const now = Date.now();
                const retryDelay = lastAttempt > 0 && now - lastAttempt < 10000
                    ? Math.max(1000, 10000 - (now - lastAttempt))
                    : 800;
                if (lastAttempt === 0 || now - lastAttempt >= 10000) {
                    try {
                        window.sessionStorage.setItem(attemptKey, String(now));
                    } catch (_) {
                        // Reload still works if sessionStorage is unavailable.
                    }
                }
                window.setTimeout(() => window.location.reload(), retryDelay);
                return;
            }

            const days = Math.floor(distance / 86400000);
            const hours = Math.floor((distance % 86400000) / 3600000);
            const minutes = Math.floor((distance % 3600000) / 60000);
            const seconds = Math.floor((distance % 60000) / 1000);

            countdown.textContent = `${days}d ${hours}h ${minutes}m ${seconds}s`;
        };

        updateCountdown();
        if (deadline > Date.now()) {
            timer = window.setInterval(updateCountdown, 1000);
        }
    };

    const initAvatarImageFallback = () => {
        const profileImage = document.querySelector('.account-avatar-photo img');
        if (profileImage) {
            const showFallback = () => {
                const username = document.querySelector('.account-profile-copy h2')?.textContent?.trim() || '?';
                const letter = document.createElement('span');
                letter.setAttribute('aria-label', 'Avatar no disponible');
                letter.textContent = Array.from(username)[0] || '?';
                profileImage.replaceWith(letter);
            };
            profileImage.addEventListener('error', showFallback, { once: true });
            if (profileImage.complete && profileImage.naturalWidth === 0) showFallback();
        }

        const headerImage = document.querySelector('.header-avatar-round img');
        if (headerImage) {
            const showHeaderFallback = () => {
                const username = document.querySelector('.signed-user')?.textContent?.trim() || '?';
                const letter = document.createElement('span');
                letter.className = 'header-avatar-fallback';
                letter.setAttribute('aria-label', 'Avatar no disponible');
                letter.textContent = Array.from(username)[0] || '?';
                headerImage.replaceWith(letter);
            };
            headerImage.addEventListener('error', showHeaderFallback, { once: true });
            if (headerImage.complete && headerImage.naturalWidth === 0) showHeaderFallback();
        }
    };

    const initAvatarPreview = () => {
        const input = document.querySelector('.account-avatar-form input[type="file"][name="avatar"]');
        const preview = document.querySelector('.account-avatar-photo');
        const form = input ? input.closest('form') : null;

        if (!input || !preview || !form) return;

        const maxSize = 5 * 1024 * 1024;
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        let previewUrl = null;

        const revokePreview = () => {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }
        };

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;

            if (!allowedTypes.includes(file.type)) {
                window.alert('Selecciona una imagen JPG, PNG, WEBP o GIF.');
                input.value = '';
                return;
            }

            if (file.size > maxSize) {
                window.alert('La imagen no puede superar los 5 MB.');
                input.value = '';
                return;
            }

            revokePreview();
            previewUrl = URL.createObjectURL(file);

            let image = preview.querySelector('img');
            if (!image) {
                image = document.createElement('img');
                image.id = 'yaniel-profile-avatar-img';
                image.width = 128;
                image.height = 128;
                image.alt = 'Vista previa de la foto de perfil';
                preview.replaceChildren(image);
            } else {
                image.id = 'yaniel-profile-avatar-img';
                image.width = 128;
                image.height = 128;
            }

            image.src = previewUrl;

            let note = form.querySelector('.account-avatar-preview-note');
            if (!note) {
                note = document.createElement('small');
                note.className = 'account-avatar-preview-note';
                note.setAttribute('role', 'status');
                input.insertAdjacentElement('afterend', note);
            }
            note.textContent = 'Vista previa: pulsa «Guardar foto» para aplicar los cambios.';
        });

        form.addEventListener('submit', (event) => {
            if (!input.files || !input.files.length) {
                event.preventDefault();
                window.alert('Primero selecciona una imagen.');
                input.focus();
            }
        });

        window.addEventListener('pagehide', revokePreview, { once: true });
    };

    const init = () => {
        initCountdown();
        initAvatarImageFallback();
        initAvatarPreview();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();

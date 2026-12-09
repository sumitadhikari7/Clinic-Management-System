(() => {
    const content = document.querySelector('[data-live-booking]');
    if (!content) return;

    const mode = content.dataset.liveBooking;
    const fragment = new URL(window.location.href);
    fragment.searchParams.set('fragment', '1');
    if (mode === 'availability') fragment.searchParams.set('date', content.dataset.bookingDate);

    const details = document.getElementById('booking-details');
    const message = document.getElementById('booking-live-message');
    let latestMarkup;
    let refreshing = false;
    let refreshAgain = false;
    let pendingReviewRefresh = false;
    let expired = false;

    const refresh = async () => {
        if (expired || document.hidden) return;
        if (mode === 'review' && content.contains(document.activeElement)) {
            pendingReviewRefresh = true;
            return;
        }
        if (refreshing) {
            refreshAgain = true;
            return;
        }

        pendingReviewRefresh = false;
        refreshing = true;
        try {
            const response = await fetch(fragment, {cache: 'no-store', redirect: 'error'});
            if (mode === 'review' && response.status === 401) {
                expired = true;
                content.replaceChildren();
                message.textContent = 'Sign in again to review bookings.';
                return;
            }
            if (!response.ok) return;
            const markup = await response.text();
            if (markup === latestMarkup) return;
            if (mode === 'review' && content.contains(document.activeElement)) {
                pendingReviewRefresh = true;
                return;
            }

            const oldTime = content.querySelector('select[name="time"]');
            const selection = oldTime?.value;
            const timeWasFocused = oldTime && oldTime === document.activeElement;
            content.innerHTML = markup;
            latestMarkup = markup;

            if (details) {
                const newTime = content.querySelector('select[name="time"]');
                details.disabled = !newTime;
                details.hidden = !newTime;

                if (selection) {
                    if (newTime && Array.from(newTime.options).some(option => option.value === selection)) {
                        newTime.value = selection;
                    } else {
                        message.textContent = 'The selected time is no longer available. Choose another time.';
                    }
                }
                if (timeWasFocused && newTime) newTime.focus({preventScroll: true});
            }
        } catch {
            // Another socket notification or the next HTTP refresh can retry.
        } finally {
            refreshing = false;
            if (refreshAgain) {
                refreshAgain = false;
                void refresh();
            }
        }
    };

    content.addEventListener('focusout', () => {
        if (pendingReviewRefresh) setTimeout(refresh, 0);
    });
    content.addEventListener('change', () => {
        if (mode === 'availability') message.textContent = '';
    });
    document.addEventListener('visibilitychange', refresh);
    setInterval(refresh, 15_000);

    const local = ['127.0.0.1', 'localhost'].includes(window.location.hostname);
    const socketUrl = content.dataset.socketUrl || (local && window.location.protocol === 'http:'
        ? 'ws://' + window.location.hostname + ':8090/booking-live'
        : '');
    let retryDelay = 1000;

    const connect = () => {
        if (!socketUrl || expired || !('WebSocket' in window)) return;
        let socket;
        try {
            socket = new WebSocket(socketUrl);
        } catch {
            return;
        }

        socket.addEventListener('open', () => {
            retryDelay = 1000;
            void refresh();
        });
        socket.addEventListener('message', event => {
            if (event.data === 'booking-changed') void refresh();
        });
        socket.addEventListener('close', () => {
            setTimeout(connect, retryDelay);
            retryDelay = Math.min(retryDelay * 2, 15_000);
        });
    };

    connect();
})();

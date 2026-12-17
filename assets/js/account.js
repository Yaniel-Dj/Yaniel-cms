(() => {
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
        if (distance < 0) {
            countdown.textContent = '¡La rifa ha terminado!';
            if (timer !== null) window.clearInterval(timer);
            return;
        }

        const days = Math.floor(distance / 86400000);
        const hours = Math.floor((distance % 86400000) / 3600000);
        const minutes = Math.floor((distance % 3600000) / 60000);
        const seconds = Math.floor((distance % 60000) / 1000);
        countdown.textContent = `${days}d ${hours}h ${minutes}m ${seconds}s`;
    };

    updateCountdown();
    if (deadline > Date.now()) timer = window.setInterval(updateCountdown, 1000);
})();

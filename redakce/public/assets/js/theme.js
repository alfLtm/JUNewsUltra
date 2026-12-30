// Runs before the first paint so a dark-mode user never sees a white flash.
try {
    const theme = localStorage.getItem('theme');
    if (theme) document.documentElement.dataset.theme = theme;
} catch { /* storage may be blocked */ }

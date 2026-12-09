(() => {
    const storageKey = 'healthtrack-theme';
    const systemTheme = matchMedia('(prefers-color-scheme: dark)');
    let choice;

    try {
        choice = localStorage.getItem(storageKey);
    } catch {
        // The theme can still change for this page when browser storage is unavailable.
    }
    if (choice !== 'light' && choice !== 'dark') choice = null;

    const applyTheme = () => {
        const theme = choice ?? (systemTheme.matches ? 'dark' : 'light');
        document.documentElement.dataset.theme = theme;
        for (const button of document.querySelectorAll('.theme-toggle')) {
            button.setAttribute('aria-pressed', String(theme === 'dark'));
        }
    };

    applyTheme();
    systemTheme.addEventListener('change', applyTheme);
    document.addEventListener('DOMContentLoaded', () => {
        for (const button of document.querySelectorAll('.theme-toggle')) {
            button.hidden = false;
            button.addEventListener('click', () => {
                choice = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
                try {
                    localStorage.setItem(storageKey, choice);
                } catch {
                    // Keep the selected theme for this page.
                }
                applyTheme();
            });
        }
        applyTheme();
    });
})();

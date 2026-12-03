window.PakNoTheme = {
    getDefault() {
        return document.documentElement.dataset.defaultTheme || 'light';
    },
    current() {
        return localStorage.getItem('pakno_theme') || this.getDefault();
    },
    apply(theme) {
        const isDark = theme === 'dark';
        document.documentElement.classList.toggle('dark', isDark);
        localStorage.setItem('pakno_theme', theme);
        document.querySelectorAll('[data-theme-label]').forEach((el) => {
            el.textContent = isDark ? 'Dark Mode' : 'Light Mode';
        });
        document.querySelectorAll('[data-theme-icon="sun"]').forEach((el) => {
            el.classList.toggle('hidden', !isDark);
        });
        document.querySelectorAll('[data-theme-icon="moon"]').forEach((el) => {
            el.classList.toggle('hidden', isDark);
        });
    },
    toggle() {
        const next = this.current() === 'dark' ? 'light' : 'dark';
        this.apply(next);
    },
    init() {
        this.apply(this.current());
    },
};

document.addEventListener('DOMContentLoaded', () => {
    window.PakNoTheme.init();
});

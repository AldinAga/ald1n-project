{{-- Theme bootstrap: one partial for layouts.app, layouts.guest and errors.minimal (the public shop renders its theme server-side from the shop_theme cookie). Sets data-theme-mode / data-theme before first paint; blocked storage keeps the markup defaults. Author: Ald1n <https://ald1n.com> --}}
<script nonce="{{ request()->attributes->get('_csp_nonce') }}">
(() => {
    try {
        const stored = localStorage.getItem('ald1n-theme-mode') || localStorage.getItem('ald1n-theme') || 'auto';
        const mode = ['auto', 'dark', 'light'].includes(stored) ? stored : 'auto';
        document.documentElement.dataset.themeMode = mode;
        document.documentElement.dataset.theme = mode === 'auto'
            ? (window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark')
            : mode;
    } catch (e) { /* storage blocked: keep the defaults from the markup */ }
})();
</script>

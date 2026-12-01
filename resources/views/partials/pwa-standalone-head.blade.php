{{-- Hides every "Install App" control when the site is running as the installed app.
     Runs in <head> so the buttons never flash on screen before being hidden. --}}
<script>
    (function () {
        var modes = ['standalone', 'fullscreen', 'minimal-ui', 'window-controls-overlay'];
        var installed = window.navigator.standalone === true
            || document.referrer.indexOf('android-app://') === 0
            || modes.some(function (m) { return window.matchMedia('(display-mode: ' + m + ')').matches; });
        if (installed) document.documentElement.classList.add('pwa-installed');
    })();
</script>
<style>
    html.pwa-installed .pwa-install-btn,
    html.pwa-installed .pwa-install-trigger,
    html.pwa-installed #pwa-mobile-banner {
        display: none !important;
    }
    @media (display-mode: standalone), (display-mode: fullscreen), (display-mode: minimal-ui), (display-mode: window-controls-overlay) {
        .pwa-install-btn,
        .pwa-install-trigger,
        #pwa-mobile-banner {
            display: none !important;
        }
    }
</style>

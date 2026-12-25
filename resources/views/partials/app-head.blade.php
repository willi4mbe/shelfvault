        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#111217">
        <meta name="color-scheme" content="dark">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="{{ __('library.brand') }}">
        <link rel="manifest" href="{{ route('pwa.manifest') }}">
        <script>
            (function (root) {
                try {
                    root.dataset.posterDensity = localStorage.getItem('libraryPosterDensity') || '1';
                    root.dataset.libraryView = localStorage.getItem('libraryView') === 'shelf' ? 'shelf' : 'grid';
                } catch (error) {
                    root.dataset.libraryView = 'grid';
                }
            })(document.documentElement);
            if ('serviceWorker' in navigator && window.isSecureContext) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register(@json(asset('sw.js'))).catch(function () {});
                });
            }
        </script>

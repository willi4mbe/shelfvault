        <meta name="theme-color" content="#111217">
        <meta name="color-scheme" content="dark light">
        <script>
            // Applied before the first paint, so the page never flashes in the other theme.
            (function (root, system) {
                var choices = ['auto', 'light', 'dark'];

                function choice() {
                    try {
                        return choices.indexOf(localStorage.getItem('theme')) > 0 ? localStorage.getItem('theme') : 'auto';
                    } catch (error) {
                        return root.dataset.themeChoice || 'auto';
                    }
                }

                function apply(value) {
                    var light = value === 'light' || (value === 'auto' && system.matches);
                    root.dataset.themeChoice = value;
                    root.dataset.theme = light ? 'light' : 'dark';
                    document.querySelector('meta[name="theme-color"]').content = light ? '#ffffff' : '#111217';
                }

                window.nextTheme = function () {
                    var next = choices[(choices.indexOf(root.dataset.themeChoice) + 1) % choices.length];
                    try { localStorage.setItem('theme', next); } catch (error) {}
                    apply(next);

                    return next;
                };

                apply(choice());
                system.addEventListener('change', function () { apply(root.dataset.themeChoice); });
                window.addEventListener('storage', function (event) { if (event.key === 'theme') apply(choice()); });
            })(document.documentElement, matchMedia('(prefers-color-scheme: light)'));
        </script>

{{-- Light, dark or whatever the device uses. The choice is applied here, before anything is painted; theme.js
     changes it later. public/offline.html carries a copy, because it can't use Blade. --}}
<meta name="color-scheme" content="light dark" />
<meta name="theme-color" content="#ffffff" data-default="#ffffff" media="(prefers-color-scheme: light)" />
<meta name="theme-color" content="#101828" data-default="#101828" media="(prefers-color-scheme: dark)" />
<script>
    (() => {
        try {
            const theme = localStorage.getItem('theme');
            if (theme !== 'light' && theme !== 'dark') return;
            document.documentElement.dataset.theme = theme;
            document.querySelector('meta[name="color-scheme"]').content = theme;
            document.querySelectorAll('meta[name="theme-color"]').forEach((meta) => {
                meta.content = theme === 'dark' ? '#101828' : '#ffffff';
            });
        } catch {
            // Storage is blocked, so the device's setting applies.
        }
    })();
</script>

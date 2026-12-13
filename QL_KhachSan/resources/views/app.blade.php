<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <script>
            try {
                if (localStorage.getItem('an-nhien-theme') === 'dark') {
                    document.documentElement.dataset.bsTheme = 'dark';
                }
            } catch {}
        </script>
        @viteReactRefresh
        @vite('resources/js/app.jsx')
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>

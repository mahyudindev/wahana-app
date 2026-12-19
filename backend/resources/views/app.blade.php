<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title inertia>Playground Management</title>
    <link rel="icon" type="image/jpeg" href="/images/playground-logo.jpg">
    <script>
        try {
            const saved = localStorage.getItem('playground-theme');
            if (saved === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @inertiaHead
</head>
<body class="bg-background text-foreground antialiased">
    @inertia
</body>
</html>

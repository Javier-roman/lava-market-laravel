<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS // MARKETPLACE</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="{{ asset('css/nexus.css') }}">
    
    @stack('styles')
</head>
<body class="bg-black text-white antialiased">
    
    @yield('content')

    @stack('scripts')
    
</body>
</html>
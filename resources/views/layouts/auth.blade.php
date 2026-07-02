<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — Presensi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#FAFAFA] font-sans antialiased text-[#09090B] min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="text-center text-xs tracking-[0.3em] uppercase font-light text-[#71717A] mb-8">
            System // Presensi
        </div>
    </div>

    <div class="mt-2 sm:mx-auto sm:w-full sm:max-w-md px-4">
        <div class="bg-white border border-[#E4E4E7] px-8 py-10 rounded-lg">
            @yield('content')
        </div>
    </div>

</body>
</html>
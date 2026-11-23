<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-[url('https://img.freepik.com/free-vector/elegant-white-background-with-shiny-lines_1017-17580.jpg?t=st=1741150963~exp=1741154563~hmac=6107b14074b4b9173380c8d784e11c2b573529db4ae2c588dfd6448ca7e5f78e&w=1380')] bg-cover bg-center">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0">
            {{-- <div>
                <a href="/">
                    <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                </a>
            </div> --}}
           

            <h1 class="font-bold text-2xl text-center text-indigo-600 mb-2 drop-shadow-lg">
                BABY ANGELIC PHARMACY
            </h1>
            <span class="center-text drop-shadow-lg">167 Country Drive Street, Country Homes Subdv., 4024</span>
            
            
            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white  shadow-md overflow-hidden sm:rounded-lg">
                
                {{ $slot }}
            </div>
        </div>
    </body>
</html>

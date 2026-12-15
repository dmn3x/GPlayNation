<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Too many requests · GPlayNation</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-bg px-6 py-12">
    <div class="card flex w-full max-w-[440px] flex-col items-center gap-3 px-8 py-10 text-center">
        <p class="text-[64px] font-semibold leading-none tracking-[-1.6px] text-faint">429</p>
        <h1 class="section-heading">Too many requests</h1>
        <p class="text-[16.2px] text-subtle">You have made too many requests in a short time. Please wait a moment and try again.</p>
        <a href="{{ route('home') }}" class="btn-primary mt-2">Back to GPlayNation</a>
    </div>
</body>
</html>

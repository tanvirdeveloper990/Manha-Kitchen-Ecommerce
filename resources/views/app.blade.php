<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php($adminFavicon = \App\Models\SiteSetting::current()['header_logo'] ?? null)
@if($adminFavicon)
<link rel="icon" href="{{ $adminFavicon }}">
@endif
@vite('resources/js/app.js')
@inertiaHead
</head>
<body>@inertia</body>
</html>

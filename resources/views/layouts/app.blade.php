<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <link rel="icon" type="image/png" href="https://vesselhost.net/storage/resources/image/hEWzaJ3QFeAivtYRpYco6OZ901ArFGeWfBXgqplX.png">
    <link rel="shortcut icon" type="image/png" href="https://vesselhost.net/storage/resources/image/hEWzaJ3QFeAivtYRpYco6OZ901ArFGeWfBXgqplX.png">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <title>{{ $title ?? 'Vessel Host' }} · Vessel Host</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/vesselhost.css') }}">
</head>
<body>
{{ $slot ?? '' }}
@yield('content')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
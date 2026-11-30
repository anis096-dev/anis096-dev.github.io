@extends('layouts.auth')

@section('title', 'Admin Demo Login')

@section('content')
    <script>
        // Same seeded CMS snapshot the admin sandbox starts from, embedded so
        // the exported demo never needs a PHP endpoint or an API call.
        window.demoSeedSnapshot = @js($snapshot);
    </script>

    @include('auth.partials.login-card', ['demoConfig' => $demoConfig])
@endsection

@extends('layouts.public')
@section('content')
<div class="container py-5" style="max-width:620px">
    <div class="bg-white rounded-4 shadow-soft p-4 p-lg-5 text-center">
        <div class="feature-icon mx-auto mb-3"><i class="bi bi-envelope-check"></i></div>
        <h2 class="fw-bold">Verify your email address</h2>
        <p class="text-secondary mt-3">We've sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Open the email and click the link to verify your Vesselhost account.</p>
        @if(session('status') === 'verification-link-sent')
            <div class="alert alert-success rounded-3 mt-3">A new verification link has been sent to your email address.</div>
        @endif
        <div class="alert alert-light border rounded-3 text-start small mt-4">
            <i class="bi bi-info-circle me-1"></i>
            If you don't see the email, check your spam or junk folder. Verification links expire for security; you can request another one below.
        </div>
        <form method="POST" action="{{ route('verification.send') }}" class="mt-4">
            @csrf
            <button type="submit" class="btn btn-vh w-100">Resend verification email</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="btn btn-link text-secondary text-decoration-none">Sign out</button>
        </form>
    </div>
</div>
@endsection

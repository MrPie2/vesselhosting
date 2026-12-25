@extends('layouts.public')
@section('content')
<div class="container py-5" style="max-width:620px">
    <div class="bg-white rounded-4 shadow-soft p-4 p-lg-5 text-center">
        <div class="feature-icon mx-auto mb-3"><i class="bi bi-patch-check-fill"></i></div>
        <h2 class="fw-bold">Email verified</h2>
        <p class="text-secondary mt-3">Your email address has been successfully verified. Your Vesselhost account is now active and ready to use.</p>
        @auth
            <a class="btn btn-vh w-100 mt-3" href="{{ route('dashboard.home') }}">Continue to dashboard</a>
        @else
            <a class="btn btn-vh w-100 mt-3" href="{{ route('login') }}">Sign in to your account</a>
        @endauth
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({
        icon: 'success',
        title: 'Account verified!',
        text: 'Your Vesselhost email address has been verified successfully.',
        confirmButtonText: 'Continue',
        confirmButtonColor: '#393185',
        allowOutsideClick: false
    });
});
</script>
@endsection

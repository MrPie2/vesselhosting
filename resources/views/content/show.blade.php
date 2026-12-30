@extends('layouts.public')
@section('content')
<article class="py-5"><div class="container" style="max-width:900px">
<nav aria-label="breadcrumb" class="mb-4"><ol class="breadcrumb small"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item"><a href="{{ route('content.index',$post->type) }}">{{ ucfirst($post->type) }}</a></li><li class="breadcrumb-item active" aria-current="page">{{ $post->title }}</li></ol></nav>
<div class="small text-vh fw-bold text-uppercase mb-2">{{ ucfirst($post->type) }} · {{ $post->published_at->format('F d, Y') }}</div>
<h1 class="display-5 fw-bold mb-3">{{ $post->title }}</h1>
@if($post->excerpt)<p class="lead text-secondary mb-4">{{ $post->excerpt }}</p>@endif
@if($post->featured_image)<img src="{{ $post->featured_image }}" alt="{{ $post->title }}" class="img-fluid w-100 rounded-4 mb-4" style="max-height:480px;object-fit:cover">@endif
<div class="content-article">{!! $post->body !!}</div>
<div class="border-top mt-5 pt-4 d-flex justify-content-between align-items-center"><a class="text-vh fw-semibold text-decoration-none" href="{{ route('content.index',$post->type) }}"><i class="bi bi-arrow-left me-1"></i> Back to {{ ucfirst($post->type) }}</a><span class="small text-secondary">Vesselhost</span></div>
</div></article>
@if($related->isNotEmpty())<section class="py-5 bg-light"><div class="container"><h2 class="h3 fw-bold mb-4">Related articles</h2><div class="row g-3">@foreach($related as $item)<div class="col-md-4"><a class="text-decoration-none text-dark" href="{{ $item->public_url }}"><div class="bg-white rounded-4 p-4 h-100"><div class="small text-vh text-uppercase mb-2">{{ ucfirst($item->type) }}</div><h5 class="fw-bold">{{ $item->title }}</h5><p class="small text-secondary mb-0">{{ $item->excerpt }}</p></div></a></div>@endforeach</div></div></section>@endif
@endsection
@push('head')
<meta name="description" content="{{ $post->seo_description ?: $post->excerpt }}">
<link rel="canonical" href="{{ $post->canonical_url ?: $post->public_url }}">
<meta property="og:title" content="{{ $post->seo_title ?: $post->title }}">
<meta property="og:description" content="{{ $post->seo_description ?: $post->excerpt }}">
<meta property="og:type" content="article">
<meta property="og:url" content="{{ $post->public_url }}">
@if($post->featured_image)<meta property="og:image" content="{{ $post->featured_image }}">@endif
@endpush
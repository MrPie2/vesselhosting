@extends('layouts.public')
@push('head')
<meta name="description" content="{{ $type==='blog'?'Vesselhost blog: practical guides and insights for websites, hosting and development.':($type==='news'?'Official Vesselhost news, product updates and announcements.':'Vesselhost knowledgebase with hosting guides, tutorials and support articles.') }}">
<meta property="og:title" content="{{ ucfirst($type) }} | Vesselhost">
<meta property="og:type" content="website">
@endpush
@section('content')
<section class="py-5 bg-light"><div class="container">
<div class="mb-4"><div class="small text-vh fw-bold text-uppercase">Vesselhost {{ $type==='knowledgebase'?'Help Center':$type }}</div><h1 class="display-5 fw-bold">{{ $type==='blog'?'Insights & ideas':($type==='news'?'Company news':'Knowledgebase') }}</h1><p class="text-secondary mb-0">{{ $type==='blog'?'Guides, ideas and practical advice for building online.':($type==='news'?'The latest updates from Vesselhost.':'Helpful guides and answers to common questions.') }}</p></div>
<div class="row g-4">
@forelse($posts as $post)
<div class="col-md-6 col-lg-4"><article class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
@if($post->featured_image)<a href="{{ $post->public_url }}"><img src="{{ $post->featured_image }}" class="card-img-top" style="height:210px;object-fit:cover" alt="{{ $post->title }}"></a>@else<div class="bg-vh text-white d-grid place-items-center" style="height:160px"><i class="bi {{ $type==='news'?'bi-newspaper':($type==='knowledgebase'?'bi-book':'bi-journal-text') }} display-3"></i></div>@endif
<div class="card-body p-4"><div class="small text-vh fw-semibold text-uppercase mb-2">{{ ucfirst($type) }} · {{ $post->published_at->format('M d, Y') }}</div><h4 class="h5 fw-bold"><a class="text-decoration-none text-dark" href="{{ $post->public_url }}">{{ $post->title }}</a></h4><p class="text-secondary small">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body),130) }}</p><a class="fw-semibold text-vh text-decoration-none" href="{{ $post->public_url }}">Read more <i class="bi bi-arrow-right"></i></a></div>
</article></div>
@empty<div class="col-12"><div class="bg-white rounded-4 p-5 text-center"><h4 class="fw-bold">Nothing published here yet</h4><p class="text-secondary mb-0">Please check back soon for new content.</p></div></div>@endforelse
</div><div class="mt-4">{{ $posts->links() }}</div>
</div></section>
@endsection
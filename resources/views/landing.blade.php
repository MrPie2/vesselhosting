@extends('layouts.public')
@section('content')
<section class="hero-vh">
  <div class="container hero-grid">
    <div class="row align-items-center g-5 w-100">
      <div class="col-lg-6">
        <div class="small fw-semibold mb-3 opacity-75"><i class="bi bi-stars"></i> Trusted infrastructure · 99.9% uptime target</div>
        <h1 class="display-4 fw-bold lh-1 mb-4">Fast, secure & reliable web hosting.</h1>
        <p class="lead opacity-75 mb-4">Launch websites, register domains and manage DNS from one modern control center.</p>
        <div class="d-flex gap-2 flex-wrap">
          <a href="{{ route('register') }}" class="btn btn-light btn-lg rounded-3 fw-bold">Get Started</a>
          <a href="#hosting" class="btn btn-outline-light btn-lg rounded-3">View Plans</a>
        </div>
        <div class="d-flex gap-4 mt-4 small opacity-75">
          <span><i class="bi bi-check-circle"></i> Free SSL</span>
          <span><i class="bi bi-check-circle"></i> SSD servers</span>
          <span><i class="bi bi-check-circle"></i> 24/7 support</span>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="glass rounded-4 shadow-soft p-4 text-dark">
          <div class="d-flex justify-content-between align-items-center mb-3"><span class="fw-bold">Vessel Control Center</span><span class="badge badge-soft">Live</span></div>
          <div class="p-4 rounded-4 bg-light mb-3"><div class="small text-secondary">Your infrastructure</div><div class="h3 fw-bold mt-1">12 services online</div><div class="progress" style="height:8px"><div class="progress-bar" style="width:92%;background:var(--vh-purple)"></div></div></div>
          <div class="row g-3">
            <div class="col-6"><div class="p-3 border rounded-4"><i class="bi bi-globe2 text-vh fs-3"></i><div class="fw-bold mt-2">Domains</div><div class="small text-secondary">DNS included</div></div></div>
            <div class="col-6"><div class="p-3 border rounded-4"><i class="bi bi-hdd-stack text-vh fs-3"></i><div class="fw-bold mt-2">Hosting</div><div class="small text-secondary">cPanel powered</div></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section id="features" class="container">
  <div class="row g-3 feature-card">
    <div class="col-md-4"><div class="bg-white rounded-4 shadow-soft p-4 h-100"><div class="feature-icon"><i class="bi bi-lightning-charge-fill"></i></div><h5 class="mt-3">Ultra Fast Speed</h5><p class="small text-secondary mb-0">SSD-backed infrastructure with optimized hosting stacks.</p></div></div>
    <div class="col-md-4"><div class="bg-white rounded-4 shadow-soft p-4 h-100"><div class="feature-icon"><i class="bi bi-shield-lock-fill"></i></div><h5 class="mt-3">SSL & Security</h5><p class="small text-secondary mb-0">Secure your websites with SSL and sensible account isolation.</p></div></div>
    <div class="col-md-4"><div class="bg-white rounded-4 shadow-soft p-4 h-100"><div class="feature-icon"><i class="bi bi-headset"></i></div><h5 class="mt-3">24/7 Support</h5><p class="small text-secondary mb-0">A customer-first support experience built into the portal.</p></div></div>
  </div>
</section>

<section id="domains" class="section-pad">
  <div class="container">
    <div class="bg-vh text-white rounded-4 p-4 p-lg-5 shadow-soft">
      <div class="row align-items-center g-4">
        <div class="col-lg-5"><div class="small opacity-75">DOMAIN REGISTRATION</div><h2 class="fw-bold mt-2">Your domain. Your DNS.</h2><p class="opacity-75 mb-0">Domain-only customers still get a complete DNS manager. Add A, CNAME, MX, TXT, NS and SRV records without buying hosting.</p></div>
        <div class="col-lg-7"><form method="POST" action="{{ route('domain.search') }}" class="bg-white p-2 rounded-3 d-flex">@csrf<input name="domain" class="form-control border-0" placeholder="Search your next domain" required><button class="btn btn-vh">Search</button></form></div>
      </div>
    </div>
  </div>
</section>

<section id="hosting" class="section-pad pt-0">
  <div class="container">
    <div class="text-center mb-5"><div class="small text-vh fw-bold">HOSTING</div><h2 class="fw-bold">Simple plans that scale</h2><p class="text-secondary">Choose a plan and provision it automatically after payment.</p></div>
    <div class="row g-4">
      @foreach([
        ['Basic','$1.99/mo','1 Website','5GB SSD Storage'],
        ['Standard','$3.99/mo','3 Websites','20GB SSD Storage'],
        ['Premium','$5.99/mo','5 Websites','50GB SSD Storage']
      ] as $i=>$plan)
      <div class="col-lg-4"><div class="price-card bg-white rounded-4 p-4 h-100 {{ $i===1 ? 'shadow-soft' : '' }}">
        @if($i===1)<span class="badge badge-soft mb-3">Most Popular</span>@endif
        <h5 class="fw-bold">{{ $plan[0] }}</h5><div class="display-6 fw-bold my-3">{{ $plan[1] }}</div>
        <div class="small text-secondary mb-4"><div>{{ $plan[2] }}</div><div>{{ $plan[3] }}</div><div>Free SSL</div><div>Priority support</div></div>
        @auth
@else
<a href="{{ route('register') }}" class="btn btn-vh w-100">Choose Plan</a>
@endauth
      </div></div>
      @endforeach
    </div>
  </div>
</section>

<section id="ai-deploy" class="section-pad ai-deploy-section">
  <div class="container">
    <div class="ai-deploy-card">
      <div class="row align-items-stretch g-0">
        <div class="col-lg-5">
          <div class="ai-deploy-visual">
            <img src="{{ asset('assets/images/ai-vesselhost-developer.svg') }}" alt="Happy developer wearing a VesselHost shirt in a server room" class="ai-deploy-art">
          </div>
        </div>
        <div class="col-lg-7">
          <div class="ai-deploy-copy">
            <div class="small text-vh fw-bold letter-spaced">AI-POWERED HOSTING</div>
            <h2 class="display-5 fw-bold mt-2 mb-3">Build with AI<br><span>deploy with Vessel Host</span></h2>
            <p class="text-secondary lead">Turn your ideas into live applications faster. Build with the AI tools you already love, then deploy your project on infrastructure designed for developers.</p>
            <div class="row g-3 mt-2">
              <div class="col-sm-6"><div class="ai-feature"><i class="bi bi-lightning-charge-fill"></i><div><strong>Ship faster</strong><small>From code to production with less friction.</small></div></div></div>
              <div class="col-sm-6"><div class="ai-feature"><i class="bi bi-cloud-check-fill"></i><div><strong>Reliable infrastructure</strong><small>Performance you can build your business on.</small></div></div></div>
              <div class="col-sm-6"><div class="ai-feature"><i class="bi bi-shield-check"></i><div><strong>Full control</strong><small>Your code, your deployment, your rules.</small></div></div></div>
              <div class="col-sm-6"><div class="ai-feature"><i class="bi bi-code-slash"></i><div><strong>Built for developers</strong><small>Simple workflows without unnecessary complexity.</small></div></div></div>
            </div>
            <a href="{{ route('register') }}" class="btn btn-vh mt-4 px-4">Get Started Free <i class="bi bi-arrow-right ms-2"></i></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="platform-marquee-section" aria-label="Deployment platforms">
  <div class="container">
    <div class="platform-heading"><span></span><div class="small text-vh fw-bold letter-spaced">DEPLOY WITH YOUR FAVORITE PLATFORMS</div><span></span></div>
    <div class="platform-marquee">
      <div class="platform-track">
        @foreach([
          ['GitHub','github/github-original.svg'],
          ['Docker','docker/docker-original.svg'],
          ['Kubernetes','kubernetes/kubernetes-plain.svg'],
          ['Jenkins','jenkins/jenkins-original.svg'],
          ['GitLab','gitlab/gitlab-original.svg'],
          ['Terraform','terraform/terraform-original.svg'],
          ['AWS','amazonwebservices/amazonwebservices-original-wordmark.svg'],
          ['DigitalOcean','digitalocean/digitalocean-original.svg'],
          ['NGINX','nginx/nginx-original.svg'],
          ['PostgreSQL','postgresql/postgresql-original.svg']
        ] as $platform)
        <div class="platform-item"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/{{ $platform[1] }}" alt="{{ $platform[0] }}"><span>{{ $platform[0] }}</span></div>
        @endforeach
        @foreach([
          ['GitHub','github/github-original.svg'],
          ['Docker','docker/docker-original.svg'],
          ['Kubernetes','kubernetes/kubernetes-plain.svg'],
          ['Jenkins','jenkins/jenkins-original.svg'],
          ['GitLab','gitlab/gitlab-original.svg'],
          ['Terraform','terraform/terraform-original.svg'],
          ['AWS','amazonwebservices/amazonwebservices-original-wordmark.svg'],
          ['DigitalOcean','digitalocean/digitalocean-original.svg'],
          ['NGINX','nginx/nginx-original.svg'],
          ['PostgreSQL','postgresql/postgresql-original.svg']
        ] as $platform)
        <div class="platform-item" aria-hidden="true"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/{{ $platform[1] }}" alt=""><span>{{ $platform[0] }}</span></div>
        @endforeach
      </div>
    </div>
  </div>
</section>

<section id="deploy" class="section-pad bg-white">
 <div class="container text-center"><div class="small text-vh fw-bold">GO LIVE IN MINUTES</div><h2 class="fw-bold mt-2">One account for your entire web stack.</h2><p class="text-secondary">Domains, DNS, hosting, billing and provisioning in one portal.</p>
 <div class="row g-3 mt-4 justify-content-center"><div class="col-md-3"><div class="p-4 border rounded-4"><i class="bi bi-globe2 fs-2 text-vh"></i><div class="fw-bold mt-2">Domains</div></div></div><div class="col-md-3"><div class="p-4 border rounded-4"><i class="bi bi-diagram-3 fs-2 text-vh"></i><div class="fw-bold mt-2">DNS</div></div></div><div class="col-md-3"><div class="p-4 border rounded-4"><i class="bi bi-server fs-2 text-vh"></i><div class="fw-bold mt-2">cPanel</div></div></div></div></div>
</section>

<section class="section-pad bg-light" id="latest-content">
  <div class="container">
    <div class="text-center mb-5">
      <div class="small text-vh fw-bold text-uppercase">EXPLORE VESSELHOST</div>
      <h2 class="fw-bold mb-1">Insights, updates & helpful guides</h2>
      <p class="text-secondary mb-0">Everything you need to stay informed and get more from your online journey.</p>
    </div>
    <div class="row g-4 align-items-stretch">
      <div class="col-lg-4">
        <div class="bg-white rounded-4 shadow-sm p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div><div class="small text-vh fw-bold text-uppercase">BLOG</div><h4 class="fw-bold mb-0">From the blog</h4></div>
            <i class="bi bi-journal-richtext fs-2 text-vh"></i>
          </div>
          @forelse(($latestBlogPosts ?? collect()) as $post)
            <article class="py-3 border-bottom">
              <div class="small text-secondary mb-1">{{ $post->published_at->format('M d, Y') }}</div>
              <h6 class="fw-bold mb-1"><a class="text-dark text-decoration-none" href="{{ $post->public_url }}">{{ $post->title }}</a></h6>
              <p class="small text-secondary mb-0">{{ $post->excerpt ?: \\Illuminate\\Support\\Str::limit(strip_tags($post->body), 90) }}</p>
            </article>
          @empty
            <p class="small text-secondary py-3 mb-0">New articles are coming soon.</p>
          @endforelse
          <a class="btn btn-outline-primary btn-sm mt-3" href="{{ route('content.index','blog') }}">Explore the blog <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="bg-white rounded-4 shadow-sm p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div><div class="small text-vh fw-bold text-uppercase">NEWS</div><h4 class="fw-bold mb-0">Latest news</h4></div>
            <i class="bi bi-megaphone fs-2 text-vh"></i>
          </div>
          @forelse(($latestNewsPosts ?? collect()) as $post)
            <article class="py-3 border-bottom">
              <div class="small text-secondary mb-1">{{ $post->published_at->format('M d, Y') }}</div>
              <h6 class="fw-bold mb-1"><a class="text-dark text-decoration-none" href="{{ $post->public_url }}">{{ $post->title }}</a></h6>
              <p class="small text-secondary mb-0">{{ $post->excerpt ?: \\Illuminate\\Support\\Str::limit(strip_tags($post->body), 90) }}</p>
            </article>
          @empty
            <p class="small text-secondary py-3 mb-0">No news updates have been published yet.</p>
          @endforelse
          <a class="btn btn-outline-primary btn-sm mt-3" href="{{ route('content.index','news') }}">All news <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="bg-white rounded-4 shadow-sm p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div><div class="small text-vh fw-bold text-uppercase">KNOWLEDGEBASE</div><h4 class="fw-bold mb-0">Helpful guides</h4></div>
            <i class="bi bi-lightbulb fs-2 text-vh"></i>
          </div>
          @forelse(($latestKnowledgebasePosts ?? collect()) as $post)
            <article class="py-3 border-bottom">
              <div class="small text-secondary mb-1">{{ $post->published_at->format('M d, Y') }}</div>
              <h6 class="fw-bold mb-1"><a class="text-dark text-decoration-none" href="{{ $post->public_url }}">{{ $post->title }}</a></h6>
              <p class="small text-secondary mb-0">{{ $post->excerpt ?: \\Illuminate\\Support\\Str::limit(strip_tags($post->body), 90) }}</p>
            </article>
          @empty
            <p class="small text-secondary py-3 mb-0">Helpful guides will appear here as they are published.</p>
          @endforelse
          <a class="btn btn-outline-primary btn-sm mt-3" href="{{ route('content.index','knowledgebase') }}">Visit knowledgebase <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
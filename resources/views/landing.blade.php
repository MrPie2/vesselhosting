@extends('layouts.public')
@section('content')
<section class="vh-hero-carousel" id="home-hero" aria-label="VesselHost highlights">
  <div class="vh-hero-slides">
    <article class="vh-hero-slide is-active" data-hero-slide="0" aria-hidden="false">
      <div class="vh-hero-backdrop vh-hero-backdrop-server"></div>
      <div class="container vh-hero-content">
        <div class="row align-items-center g-4">
          <div class="col-lg-6 vh-hero-copy">
            <span class="vh-hero-eyebrow"><i class="bi bi-lightning-charge-fill"></i> ENTERPRISE-GRADE HOSTING</span>
            <h1>Infrastructure<br><span>that moves your business forward.</span></h1>
            <p>Serious hosting for ambitious businesses. Launch websites, run applications and manage your digital infrastructure from one powerful platform.</p>
            <div class="vh-hero-actions">
              <a href="{{ route('register') }}" class="btn btn-vh btn-lg">Get Started <i class="bi bi-arrow-right ms-2"></i></a>
              <a href="#hosting" class="btn vh-btn-glass btn-lg">Explore Hosting</a>
            </div>
            <div class="vh-hero-proof"><span><i class="bi bi-shield-check"></i> Secure by design</span><span><i class="bi bi-speedometer2"></i> Built for speed</span></div>
          </div>
          <div class="col-lg-6 vh-hero-art-wrap">
            <div class="vh-server-glow"></div>
            <img class="vh-hero-art vh-engineer-art" src="{{ url('/assets/images/ai-vesselhost-developer.svg') }}?v={{ filemtime(public_path('assets/images/ai-vesselhost-developer.svg')) }}" alt="VesselHost engineer working in a modern server room">
            <div class="vh-infra-panel" aria-label="VesselHost infrastructure overview">
              <div class="vh-infra-panel-head"><div><span class="vh-infra-kicker">VESSELHOST CONTROL PLANE</span><strong>Infrastructure overview</strong></div><span class="vh-infra-live"><i></i> PLATFORM</span></div>
              <div class="vh-infra-visual"><div class="vh-infra-core"><i class="bi bi-cloud-check-fill"></i><strong>VesselHost</strong><small>Hosting platform</small></div><span class="vh-infra-line vh-infra-line-a"></span><span class="vh-infra-line vh-infra-line-b"></span><span class="vh-infra-line vh-infra-line-c"></span><div class="vh-infra-node vh-infra-node-a"><i class="bi bi-hdd-rack"></i><span>Web hosting</span></div><div class="vh-infra-node vh-infra-node-b"><i class="bi bi-shield-lock"></i><span>Security</span></div><div class="vh-infra-node vh-infra-node-c"><i class="bi bi-rocket-takeoff"></i><span>Deployment</span></div></div>
              <div class="vh-infra-footer"><span><i class="bi bi-hdd-network"></i> Hosting infrastructure</span><span><i class="bi bi-diagram-3"></i> Connected services</span></div>
            </div>
          </div>
        </div>
      </div>
    </article>

    <article class="vh-hero-slide" data-hero-slide="1" aria-hidden="true">
      <div class="vh-hero-backdrop vh-hero-backdrop-github"></div>
      <div class="container vh-hero-content">
        <div class="row align-items-center g-4">
          <div class="col-lg-6 vh-hero-copy">
            <span class="vh-hero-eyebrow"><i class="bi bi-git"></i> DEVELOPER-FIRST DEPLOYMENTS</span>
            <h2>From GitHub<br><span>to live in minutes.</span></h2>
            <p>Connect your repository, deploy your application and ship updates with a workflow designed to keep developers moving.</p>
            <div class="vh-hero-actions">
              <a href="{{ route('register') }}" class="btn btn-vh btn-lg">Start Deploying <i class="bi bi-arrow-right ms-2"></i></a>
              <a href="#deploy" class="btn vh-btn-glass btn-lg">How it works</a>
            </div>
            <div class="vh-hero-proof"><span><i class="bi bi-github"></i> GitHub integration</span><span><i class="bi bi-rocket-takeoff"></i> Faster releases</span></div>
          </div>
          <div class="col-lg-6 vh-hero-art-wrap">
            <div class="vh-deploy-visual">
              <div class="vh-deploy-orbit"></div>
              <div class="vh-deploy-topline"><span class="vh-window-dot"></span><span class="vh-window-dot"></span><span class="vh-window-dot"></span><small>VESSELHOST DEPLOYMENT</small></div>
              <div class="vh-deploy-logos"><span class="vh-deploy-vessel"><i class="bi bi-cloud-arrow-up-fill"></i><b>VesselHost</b></span><i class="bi bi-x-lg"></i><span class="vh-github-mark"><i class="bi bi-github"></i></span></div>
              <div class="vh-repo-card"><div class="vh-repo-icon"><i class="bi bi-code-slash"></i></div><div><strong>my-awesome-project</strong><small>main · Latest commit pushed</small></div><span class="vh-branch-pill">main</span></div>
              <div class="vh-deploy-progress"><div class="d-flex justify-content-between"><strong>Deployment complete</strong><span>100%</span></div><div class="progress"><div class="progress-bar" style="width:100%"></div></div></div>
              <div class="vh-deploy-success"><i class="bi bi-check-circle-fill"></i><span><strong>Your project is live</strong><small>Build successful · Ready to visit</small></span></div>
              <div class="vh-code-float"><i class="bi bi-terminal"></i> git push origin main <span>✓</span></div>
            </div>
          </div>
        </div>
      </div>
    </article>

    <article class="vh-hero-slide" data-hero-slide="2" aria-hidden="true">
      <div class="vh-hero-backdrop vh-hero-backdrop-cloud"></div>
      <div class="container vh-hero-content">
        <div class="row align-items-center g-4">
          <div class="col-lg-6 vh-hero-copy">
            <span class="vh-hero-eyebrow"><i class="bi bi-cloud-fill"></i> FLEXIBLE CLOUD INFRASTRUCTURE</span>
            <h2>Cloud power.<br><span>Room to scale.</span></h2>
            <p>Give your websites and applications a reliable home with flexible resources, dependable performance and room to grow.</p>
            <div class="vh-hero-actions">
              <a href="#hosting" class="btn btn-vh btn-lg">Find Your Hosting <i class="bi bi-arrow-right ms-2"></i></a>
              <a href="#features" class="btn vh-btn-glass btn-lg">Explore Features</a>
            </div>
            <div class="vh-hero-proof"><span><i class="bi bi-arrows-angle-expand"></i> Flexible resources</span><span><i class="bi bi-cloud-check"></i> Reliable hosting</span></div>
          </div>
          <div class="col-lg-6 vh-hero-art-wrap">
            <div class="vh-cloud-visual">
              <div class="vh-cloud-halo"></div>
              <i class="bi bi-cloud-fill vh-cloud-icon"></i>
              <div class="vh-cloud-link vh-cloud-link-one"></div><div class="vh-cloud-link vh-cloud-link-two"></div>
              <div class="vh-cloud-nodes">
                <div class="vh-cloud-node"><i class="bi bi-server"></i><span>Compute</span><b>Online</b></div>
                <div class="vh-cloud-node"><i class="bi bi-database-fill"></i><span>Storage</span><b>Online</b></div>
                <div class="vh-cloud-node"><i class="bi bi-globe2"></i><span>Network</span><b>Online</b></div>
              </div>
              <div class="vh-cloud-caption"><i class="bi bi-activity"></i><span><strong>Built to grow with you</strong><small>Flexible. Reliable. Always on.</small></span></div>
            </div>
          </div>
        </div>
      </div>
    </article>
  </div>
  <button class="vh-hero-arrow vh-hero-prev" type="button" aria-label="Previous slide" data-hero-prev><i class="bi bi-chevron-left"></i></button>
  <button class="vh-hero-arrow vh-hero-next" type="button" aria-label="Next slide" data-hero-next><i class="bi bi-chevron-right"></i></button>
  <div class="vh-hero-controls" role="group" aria-label="Choose a hero slide">
    <button type="button" class="is-active" aria-label="Show slide 1" aria-current="true" data-hero-indicator="0"></button>
    <button type="button" aria-label="Show slide 2" aria-current="false" data-hero-indicator="1"></button>
    <button type="button" aria-label="Show slide 3" aria-current="false" data-hero-indicator="2"></button>
  </div>
  <div class="vh-hero-bottom">
    <div class="container">
      <div class="row g-3">
        <div class="col-6 col-lg-3"><div><i class="bi bi-lightning-charge-fill"></i><span><strong>Fast performance</strong><small>Optimized hosting</small></span></div></div>
        <div class="col-6 col-lg-3"><div><i class="bi bi-shield-lock-fill"></i><span><strong>Security first</strong><small>Protection built in</small></span></div></div>
        <div class="col-6 col-lg-3"><div><i class="bi bi-headset"></i><span><strong>Expert support</strong><small>Here when you need us</small></span></div></div>
        <div class="col-6 col-lg-3"><div><i class="bi bi-layers-fill"></i><span><strong>Room to scale</strong><small>Grow without limits</small></span></div></div>
      </div>
    </div>
  </div>
</section>
<script>
(function () {
    function initVesselHostHero() {
        var carousel = document.getElementById('home-hero');
        if (!carousel || carousel.dataset.carouselReady === 'true') return;
        var slides = Array.prototype.slice.call(carousel.querySelectorAll('[data-hero-slide]'));
        var indicators = Array.prototype.slice.call(carousel.querySelectorAll('[data-hero-indicator]'));
        var previous = carousel.querySelector('[data-hero-prev]');
        var next = carousel.querySelector('[data-hero-next]');
        if (slides.length < 2) return;
        carousel.dataset.carouselReady = 'true';
        var current = 0;
        var timer = null;
        var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function show(index) {
            current = (index + slides.length) % slides.length;
            slides.forEach(function (slide, i) {
                var active = i === current;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', active ? 'false' : 'true');
            });
            indicators.forEach(function (button, i) {
                var active = i === current;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-current', active ? 'true' : 'false');
            });
        }
        function stop() {
            if (timer) window.clearInterval(timer);
            timer = null;
        }
        function start() {
            stop();
            if (!reduced && !document.hidden) {
                timer = window.setInterval(function () { show(current + 1); }, 5000);
            }
        }
        if (previous) previous.addEventListener('click', function () { show(current - 1); start(); });
        if (next) next.addEventListener('click', function () { show(current + 1); start(); });
        indicators.forEach(function (button) {
            button.addEventListener('click', function () {
                show(parseInt(button.getAttribute('data-hero-indicator'), 10) || 0);
                start();
            });
        });
        carousel.addEventListener('mouseenter', stop);
        carousel.addEventListener('mouseleave', start);
        carousel.addEventListener('focusin', stop);
        carousel.addEventListener('focusout', function (event) {
            if (!carousel.contains(event.relatedTarget)) start();
        });
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) stop(); else start();
        });
        show(0);
        start();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initVesselHostHero);
    } else {
        initVesselHostHero();
    }
})();
</script>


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
            <img src="{{ url('/assets/images/ai-vesselhost-developer.svg') }}?v={{ filemtime(public_path('assets/images/ai-vesselhost-developer.svg')) }}" alt="Happy developer wearing a VesselHost shirt in a server room" class="ai-deploy-art">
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
              <p class="small text-secondary mb-0">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 90) }}</p>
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
              <p class="small text-secondary mb-0">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 90) }}</p>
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
              <p class="small text-secondary mb-0">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 90) }}</p>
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
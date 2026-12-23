@extends('layouts.dashboard')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <span class="badge bg-light text-dark mb-2">Checkout</span>
        <h3 class="fw-bold mb-1">Review your order</h3>
        <p class="text-secondary mb-0">Confirm your domain and hosting selections before payment.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger rounded-3">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('checkout.place') }}">
        @csrf
        <div class="row g-4">
            <div class="col-lg-8">
                @foreach($items as $item)
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between gap-3">
                                <div>
                                    <div class="small text-uppercase text-secondary fw-semibold">{{ $item['type'] === 'domain' ? 'Domain' : 'Hosting' }}</div>
                                    <h5 class="fw-bold mb-1">{{ $item['type'] === 'domain' ? $item['domain'] : $item['plan']->name }}</h5>
                                    @if($item['type'] !== 'domain')
                                    <div class="small text-secondary">{{ $item['billing_cycle'] }} month billing period</div>
                                    @endif
                                </div>
                                <strong>{{ $currency }} {{ number_format($item['total'], 2) }}</strong>
                            </div>

                            <hr>

                            <div class="row g-3 small">
                                <div class="col-md-6">
                                    <span class="text-secondary d-block">Domain</span>
                                    <strong>{{ $item['domain'] }}</strong>
                                    @if(($item['domain_price'] ?? 0) > 0)
                                        <div class="text-secondary mt-1">{{ $currency }} {{ number_format($item['domain_price'], 2) }} domain fee / year</div>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <span class="text-secondary d-block">Product</span>
                                    <strong>{{ $item['type'] === 'domain' ? 'Domain registration' : ucfirst($item['domain_option']) . ' + hosting' }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="alert alert-light border rounded-3 small">
                    Your payment is processed by Paystack. The hosting account is not created until the payment is successfully verified on the server.
                </div>

                @if($requiresRegistrantDetails)
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-1">Domain registrant information</h5>
                            <p class="text-secondary small mb-3">Enter the legal contact details of the person or company that will own the registered domain. These details are submitted to the domain registrar.</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full name *</label>
                                    <input class="form-control" name="registrant[name]" value="{{ old('registrant.name', auth()->user()->name) }}" required maxlength="255">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email address *</label>
                                    <input class="form-control" type="email" name="registrant[email]" value="{{ old('registrant.email', auth()->user()->email) }}" required maxlength="255">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Company (optional)</label>
                                    <input class="form-control" name="registrant[company]" value="{{ old('registrant.company') }}" maxlength="255">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone number *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">+</span>
                                        <input class="form-control" name="registrant[phone_cc]" value="{{ old('registrant.phone_cc', '234') }}" required inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" aria-label="Phone country calling code">
                                        <input class="form-control" name="registrant[phone]" value="{{ old('registrant.phone') }}" required inputmode="numeric" pattern="[0-9]{4,15}" placeholder="Phone number without country code">
                                    </div>
                                    <div class="form-text">Enter country calling code and phone number separately.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Street address *</label>
                                    <input class="form-control" name="registrant[address_line_1]" value="{{ old('registrant.address_line_1') }}" required maxlength="64">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Address line 2</label>
                                    <input class="form-control" name="registrant[address_line_2]" value="{{ old('registrant.address_line_2') }}" maxlength="64">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">City *</label>
                                    <input class="form-control" name="registrant[city]" value="{{ old('registrant.city') }}" required maxlength="64">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">State / Province *</label>
                                    <input class="form-control" name="registrant[state]" value="{{ old('registrant.state') }}" required maxlength="128">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Country code (ISO 2-letter) *</label>
                                    <input class="form-control text-uppercase" name="registrant[country]" value="{{ old('registrant.country', 'NG') }}" required minlength="2" maxlength="2" pattern="[A-Za-z]{2}" placeholder="NG">
                                    <div class="form-text">For example: NG, US, GB.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Postal / ZIP code *</label>
                                    <input class="form-control" name="registrant[zipcode]" value="{{ old('registrant.zipcode') }}" required maxlength="16">
                                </div>
                                <div class="col-12">
                                    <hr>
                                    <h6 class="fw-bold mb-1">Domain nameservers</h6>
                                    <p class="text-secondary small">Enter the nameservers that should be assigned to this domain. Use Vesselhost nameservers if you want to host the website with us.</p>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Nameserver 1 *</label>
                                    <input class="form-control" name="registrant[nameservers][]" value="{{ old('registrant.nameservers.0', config('services.resellerclub.nameservers.0')) }}" required placeholder="ns1.example.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Nameserver 2 *</label>
                                    <input class="form-control" name="registrant[nameservers][]" value="{{ old('registrant.nameservers.1', config('services.resellerclub.nameservers.1')) }}" required placeholder="ns2.example.com">
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm sticky-lg-top" style="top: 1rem;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Order summary</h5>

                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-secondary">Subtotal</span>
                            <span>{{ $currency }} {{ number_format($subtotal, 2) }}</span>
                        </div>

                        <div class="d-flex justify-content-between border-top pt-3">
                            <strong>Total</strong>
                            <strong class="fs-5">{{ $currency }} {{ number_format($subtotal, 2) }}</strong>
                        </div>

                        <button class="btn btn-dark w-100 mt-4 py-3">
                            <i class="bi bi-lock me-2"></i>Continue to Payment
                        </button>

                        <a href="{{ route('cart.index') }}" class="btn btn-link w-100 mt-2 text-decoration-none">
                            Back to cart
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

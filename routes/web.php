<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DnsRecordController;
use App\Http\Controllers\DomainController;
use App\Http\Controllers\DomainSearchController;
use App\Http\Controllers\HostingController;
use App\Http\Controllers\DeploymentController;
use App\Http\Controllers\HostingTicketController;
use App\Http\Controllers\CustomerSupportController;
use App\Http\Controllers\HostingServiceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\AdminInvoiceController;
use App\Http\Controllers\AdminSupportController;
use App\Http\Controllers\AdminBroadcastController;
use App\Http\Controllers\CustomerNotificationController;
use App\Http\Controllers\AdminHostingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ResellerClubController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\AdminResourceController;
use App\Http\Controllers\AdminActivityController;
use App\Http\Controllers\AdminContentController;
use App\Http\Controllers\AdminServerController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\SitemapController;
use App\Models\ContentPost;

use Illuminate\Support\Facades\Route;

Route::get('/', fn() => view('landing', [
    'latestBlogPosts' => ContentPost::published()->where('type', 'blog')->latest('published_at')->take(3)->get(),
    'latestNewsPosts' => ContentPost::published()->where('type', 'news')->latest('published_at')->take(3)->get(),
    'latestKnowledgebasePosts' => ContentPost::published()->where('type', 'knowledgebase')->latest('published_at')->take(3)->get(),
]))->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemap-content.xml', [SitemapController::class, 'content'])->name('sitemap.content');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/{type}', [ContentController::class, 'index'])->whereIn('type', ['blog', 'news', 'knowledgebase'])->name('content.index');
Route::get('/{type}/{slug}', [ContentController::class, 'show'])->whereIn('type', ['blog', 'news', 'knowledgebase'])->name('content.show');
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');
Route::post('/domain-search',[DomainSearchController::class,'search'])->name('domain.search');
Route::get('/domain-av',[ResellerClubController::class,'check'])->name('domain.av');
Route::get('/domain-suggestions',[ResellerClubController::class,'suggestions'])->name('domain.suggestions');

Route::middleware('guest')->group(function(){
    Route::get('/login',[AuthController::class,'showLogin'])->name('login');
    Route::post('/login',[AuthController::class,'login'])->name('login.store');
    Route::get('/register',[AuthController::class,'showRegister'])->name('register');
    Route::post('/register',[AuthController::class,'register'])->name('register.store');
});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');
});
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
Route::get('/email/verified', [EmailVerificationController::class, 'success'])->name('verification.success');


Route::get('/regiter-domain', function(){
    return view('domain-register');
});

Route::post('/domain-s', [SearchController::class, 'search_domain'])->name('dashboard.domain-s');
Route::get('/dashboard/products/index', [PlanController::class, 'index'])->name('dashboard.products');
Route::get('/dashboard/products/single-product/{id}', [PlanController::class, 'single_prod'])->name('dashboard.single-product');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/domain', [CartController::class, 'addDomain'])->name('cart.domain');
Route::delete('/cart/{key}', [CartController::class, 'remove'])->name('cart.remove');


Route::middleware(['auth','verified.customer'])->prefix('checkout')->name('checkout.')->group(function(){
    Route::get('/',[CheckoutController::class,'show'])->name('show');
    Route::post('/',[CheckoutController::class,'placeOrder'])->name('place');
});

Route::middleware(['auth','verified.customer'])->prefix('dashboard')->name('dashboard.')->group(function(){
    Route::get('/',[ClientController::class,'index'])->name('home');

    Route::get('/domains',[DomainController::class,'index'])->name('domains');
    Route::get('/domains/{domain}',[DomainController::class,'show'])->name('domains.show');
    Route::post('/domains/{domain}/renew',[DomainController::class,'renew'])->name('domains.renew');
    Route::post('/domains/{domain}/nameservers',[DomainController::class,'updateNameservers'])->name('domains.nameservers');
    Route::post('/domains/{domain}/dns',[DnsRecordController::class,'store'])->name('dns.store');
    Route::delete('/domains/{domain}/dns/{record}',[DnsRecordController::class,'destroy'])->name('dns.destroy');

    Route::get('/deployment',[DeploymentController::class,'index'])->name('deployment');
    Route::get('/deployment/github/connect',[DeploymentController::class,'redirectToGithub'])->name('deployment.github.connect');
    Route::get('/deployment/github/callback',[DeploymentController::class,'githubCallback'])->name('deployment.github.callback');
    Route::post('/deployment/connect',[DeploymentController::class,'connect'])->name('deployment.connect');
    Route::post('/deployment/create-repository',[DeploymentController::class,'createRepository'])->name('deployment.create-repository');
    Route::post('/deployment/{project}/prepare-ssh',[DeploymentController::class,'prepareSsh'])->whereNumber('project')->name('deployment.prepare-ssh');

    Route::get('/hosting',[HostingController::class,'index'])->name('hosting');
    Route::get('/hosting/{hosting}/cpanel-login',[HostingController::class,'loginToCpanel'])->whereNumber('hosting')->name('hosting.cpanel-login');
    Route::get('/hosting/{hosting}/cpanel-api-tokens',[HostingController::class,'loginToCpanelApiTokens'])->whereNumber('hosting')->name('hosting.cpanel-api-tokens');
    Route::get('/hosting/{hosting}',[HostingController::class,'show'])->whereNumber('hosting')->name('hosting.show');
    Route::post('/hosting/{hosting}/tickets',[HostingTicketController::class,'store'])->whereNumber('hosting')->name('hosting.tickets.store');
    Route::post('/hosting/{hosting}/emails',[HostingServiceController::class,'storeEmail'])->whereNumber('hosting')->name('hosting.emails.store');
    Route::delete('/hosting/{hosting}/emails',[HostingServiceController::class,'destroyEmail'])->whereNumber('hosting')->name('hosting.emails.destroy');
    Route::post('/hosting/{hosting}/databases',[HostingServiceController::class,'storeDatabase'])->whereNumber('hosting')->name('hosting.databases.store');
    Route::post('/hosting/{hosting}/database-users',[HostingServiceController::class,'storeDatabaseUser'])->whereNumber('hosting')->name('hosting.database-users.store');
    Route::delete('/hosting/{hosting}/databases',[HostingServiceController::class,'destroyDatabase'])->whereNumber('hosting')->name('hosting.databases.destroy');
    Route::get('/hosting/{hosting}/phpmyadmin',[HostingServiceController::class,'phpMyAdmin'])->whereNumber('hosting')->name('hosting.phpmyadmin');

    Route::get('/notifications',[CustomerNotificationController::class,'index'])->name('notifications');
    Route::post('/notifications/read-all',[CustomerNotificationController::class,'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{notification}',[CustomerNotificationController::class,'read'])->name('notifications.read');
    Route::get('/support',[CustomerSupportController::class,'index'])->name('support');
    Route::post('/support/{ticket}/reply',[CustomerSupportController::class,'reply'])->name('support.reply');
    Route::post('/support',[CustomerSupportController::class,'store'])->name('support.store');
    Route::get('/orders',[OrderController::class,'index'])->name('orders');
    Route::get('/orders/{order}',[OrderController::class,'show'])->name('orders.show');

    Route::post('/payments/paystack/initialize/{order}',[PaymentController::class,'initialize'])->name('payments.initialize');
    Route::get('/payments/paystack/callback',[PaymentController::class,'callback'])->name('payments.callback');
});
Route::post('/payments/paystack/webhook',[PaymentController::class,'webhook'])->name('payments.paystack.webhook');
Route::get('/admin',[AdminController::class,'index'])->name('home');

Route::middleware(['auth','admin'])->prefix('admin')->name('admin.')->group(function(){
    Route::get('/admin',[AdminController::class,'index'])->name('home');
    Route::get('/activity',[AdminActivityController::class,'index'])->name('activity');
    Route::get('/servers',[AdminServerController::class,'index'])->name('servers');
    Route::post('/servers',[AdminServerController::class,'store'])->name('servers.store');
    Route::get('/content',[AdminContentController::class,'index'])->name('content.index');
    Route::get('/content/create',[AdminContentController::class,'create'])->name('content.create');
    Route::post('/content',[AdminContentController::class,'store'])->name('content.store');
    Route::get('/content/{post}/edit',[AdminContentController::class,'edit'])->name('content.edit');
    Route::put('/content/{post}',[AdminContentController::class,'update'])->name('content.update');
    Route::delete('/content/{post}',[AdminContentController::class,'destroy'])->name('content.destroy');
    Route::get('/customers',[AdminController::class,'customers'])->name('customers');
    Route::get('/customers/{customer}',[AdminCustomerController::class,'show'])->whereNumber('customer')->name('customers.show');
    Route::post('/hosting/{hosting}/renewal-invoice',[AdminInvoiceController::class,'hostingRenewal'])->name('hosting.renewal-invoice');
    Route::post('/domains/{domain}/renewal-invoice',[AdminInvoiceController::class,'domainRenewal'])->name('domains.renewal-invoice');
    Route::post('/orders/{order}/confirm-domain-renewal',[AdminInvoiceController::class,'confirmDomainRenewal'])->name('orders.confirm-domain-renewal');
    Route::get('/notifications',[CustomerNotificationController::class,'index'])->name('notifications');
    Route::post('/notifications/read-all',[CustomerNotificationController::class,'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{notification}',[CustomerNotificationController::class,'read'])->name('notifications.read');
    Route::get('/broadcasts',[AdminBroadcastController::class,'index'])->name('broadcasts');
    Route::post('/broadcasts',[AdminBroadcastController::class,'store'])->name('broadcasts.store');
    Route::get('/support',[AdminSupportController::class,'index'])->name('support');
    Route::post('/support/{ticket}/reply',[AdminSupportController::class,'reply'])->name('support.reply');
    Route::patch('/support/{ticket}',[AdminSupportController::class,'updateStatus'])->name('support.update');
    Route::get('/orders',[AdminController::class,'orders'])->name('orders');
    Route::post('/orders/{order}/mark-paid-offline',[AdminController::class,'markOrderPaidOffline'])->name('orders.mark-paid-offline');
    Route::post('/orders/{order}/retry-provisioning',[AdminController::class,'retryOrderProvisioning'])->name('orders.retry-provisioning');
    Route::post('/orders/{order}/registrant',[AdminController::class,'updateOrderRegistrant'])->name('orders.registrant');

    Route::get('/domains',[AdminController::class,'domains'])->name('domains');
    Route::post('/domains/{domain}/retry-registration',[AdminController::class,'retryDomainRegistration'])->name('domains.retry-registration');
    Route::post('/domains/{domain}/mark-external',[AdminController::class,'markDomainExternal'])->name('domains.mark-external');
    Route::get('/hosting',[AdminController::class,'hosting'])->name('hosting');
    Route::post('/hosting/{hosting}/primary-domain',[AdminHostingController::class,'changePrimaryDomain'])->name('hosting.primary-domain');
    Route::post('/hosting/{hosting}/transfer',[AdminHostingController::class,'transfer'])->whereNumber('hosting')->name('hosting.transfer');
    Route::post('/hosting/{hosting}/suspend',[AdminHostingController::class,'suspend'])->name('hosting.suspend');
    Route::post('/hosting/{hosting}/unsuspend',[AdminHostingController::class,'unsuspend'])->name('hosting.unsuspend');
    Route::delete('/hosting/{hosting}/terminate',[AdminHostingController::class,'terminate'])->name('hosting.terminate');
    Route::post('/hosting/{hosting}/nameservers',[AdminHostingController::class,'updateNameservers'])->name('hosting.nameservers');
    Route::post('/hosting/{hosting}/glue-records',[AdminHostingController::class,'setGlueRecords'])->name('hosting.glue-records.store');
    Route::delete('/hosting/{hosting}/glue-records',[AdminHostingController::class,'removeGlueRecords'])->name('hosting.glue-records.destroy');
    Route::post('/hosting/{hosting}/registrant',[AdminHostingController::class,'updateRegistrant'])->name('hosting.registrant');
    Route::post('/hosting/{hosting}/resend-verification',[AdminHostingController::class,'resendVerificationEmail'])->name('hosting.resend-verification');
    Route::get('/hosting/{hosting}/account-info',[AdminHostingController::class,'accountInfo'])->name('hosting.account-info');
    Route::get('/plans',[AdminController::class,'plans'])->name('plans');
    Route::patch('/plans/{plan}',[AdminController::class,'updatePlan'])->name('plans.update');
    Route::get('/resources',[AdminResourceController::class,'index'])->name('resources');
    Route::post('/resources',[AdminResourceController::class,'store'])->name('resources.store');
    Route::patch('/resources/{resource}',[AdminResourceController::class,'update'])->whereNumber('resource')->name('resources.update');
    Route::delete('/resources/{resource}',[AdminResourceController::class,'destroy'])->whereNumber('resource')->name('resources.destroy');
    Route::get('/domain-prices',[AdminController::class,'domainPrices'])->name('domain-prices');
    Route::post('/domain-prices',[AdminController::class,'storeDomainPrice'])->name('domain-prices.store');
    Route::patch('/domain-prices/{domainPrice}',[AdminController::class,'updateDomainPrice'])->name('domain-prices.update');
});
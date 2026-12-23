<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Plan;

class PlanController
{
 public function index(){
    $hosting_plan = Plan::get();
    $currency = strtoupper((string) config('services.paystack.currency', 'NGN'));
    $ngnRate = $currency === 'NGN' ? (float) config('services.paystack.ngn_per_usd', 1398.59) : 1;
    return view('/dashboard/products/index', compact('hosting_plan', 'ngnRate', 'currency'));
 }
 public function single_prod($id){
    $plan = Plan::where('id',$id)->firstOrFail();
    $ngnRate = (float) config('services.paystack.ngn_per_usd', 1398.59);
    $currency = config('services.paystack.currency', 'NGN');
    return view('/dashboard/products/single-product', compact('plan', 'ngnRate', 'currency'));
 }
}

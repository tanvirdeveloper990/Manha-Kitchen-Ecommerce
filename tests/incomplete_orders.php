<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\IncompleteOrder;
function check($ok,$message){if(!$ok)throw new RuntimeException($message);echo "PASS: $message\n";}
function req($data){global $app;$r=Request::create('/incomplete-orders','POST',$data);$app->instance('request',$r);$r->setUserResolver(fn()=>null);$r->setLaravelSession($app->make('session.store'));return $r;}
DB::beginTransaction();
try {
    $product=App\Models\Product::create(['name'=>'Incomplete fixture','regular_price'=>100,'stock'=>5,'status'=>true]);
    $controller=new App\Http\Controllers\IncompleteOrderController;
    $data=['stage'=>'cart','items'=>[['product_id'=>$product->id,'quantity'=>2]],'subtotal'=>1];
    $controller->store(req($data));
    $record=IncompleteOrder::where('session_key',IncompleteOrder::sessionKey(req([])))->firstOrFail();
    check((float)$record->subtotal===200.0 && !$record->phone,'Anonymous cart captured using server prices');
    check($product->fresh()->stock===5,'Incomplete cart does not reserve stock');
    $viewer=req([]);
    $viewer->setUserResolver(fn()=>new class { public function hasPermission($permission){return $permission==='orders.manage';} });
    $detail=$controller->show($viewer,$record);
    $props=(new ReflectionProperty($detail,'props'))->getValue($detail);
    check($props['record']['items'][0]['product_name']==='Incomplete fixture' && !isset($props['record']['session_key']),'View details exposes selected products without session key');
    $viewer->setUserResolver(fn()=>new class { public function hasPermission($permission){return false;} });
    try { $controller->show($viewer,$record); throw new RuntimeException('Unauthorized details exposed'); }
    catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { check($e->getStatusCode()===403,'Details require order management permission'); }
    $controller->store(req([...$data,'stage'=>'checkout','phone'=>'01700000000','customer_name'=>'Test customer','address'=>'Dhaka']));
    check($record->fresh()->phone==='01700000000' && $record->fresh()->stage==='checkout','Checkout details update the same cart');
    $controller->store(req($data));
    check($record->fresh()->phone==='01700000000' && $record->fresh()->stage==='checkout','Cart changes preserve contact details and checkout stage');
    $checkout=new App\Http\Controllers\CheckoutController;
    $checkout->store(req([...$data,'customer_name'=>'Test customer','phone'=>'01700000000','address'=>'Dhaka','area'=>'inside_dhaka','payment_method'=>'cash_on_delivery','policy_accepted'=>true]));
    check(!$record->fresh(),'Placed order removes incomplete entry');
    $controller->store(req($data));
    $controller->store(req(['stage'=>'cart','items'=>[]]));
    check(!IncompleteOrder::where('session_key',IncompleteOrder::sessionKey(req([])))->exists(),'Empty cart removes incomplete entry');
    $other=req([]);$other->session()->put('incomplete_order_key','other-session');
    check(IncompleteOrder::sessionKey($other)!==$record->session_key,'Different sessions have separate carts');
} finally { DB::rollBack(); }

<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\BlockedIp;
use App\Models\Order;
use App\Models\User;
function check($ok,$message){if(!$ok)throw new RuntimeException($message);echo "PASS: $message\n";}
function req($data=[],$user=null,$ip='192.0.2.45') {
    global $app;
    $r=Request::create('/checkout','POST',$data,[],[],['REMOTE_ADDR'=>$ip,'HTTP_X_FORWARDED_FOR'=>'192.0.2.200']);
    $app->instance('request',$r);$r->setUserResolver(fn()=>$user); $r->setLaravelSession($app->make('session.store'));return $r;
}
DB::beginTransaction();
try {
    $admin=User::forceCreate(['name'=>'IP test admin','email'=>uniqid().'@example.test','password'=>'test','is_admin'=>true,'is_super_admin'=>true]);
    $customer=User::forceCreate(['name'=>'IP test customer','email'=>uniqid().'@example.test','password'=>'test','last_ip_address'=>'192.0.2.45']);
    $product=App\Models\Product::create(['name'=>'IP fixture','regular_price'=>100,'stock'=>10,'status'=>true]);
    $data=['customer_name'=>'IP fixture','phone'=>'01700000000','address'=>'Dhaka','area'=>'inside_dhaka','payment_method'=>'cash_on_delivery','policy_accepted'=>true,'ip_address'=>'192.0.2.200','items'=>[['product_id'=>$product->id,'quantity'=>1]]];
    $checkout=new App\Http\Controllers\CheckoutController;
    $controller=new App\Http\Controllers\AdminCustomerController;
    $checkout->store(req($data)); $order=Order::latest('id')->firstOrFail();
    check($order->ip_address==='192.0.2.45','Order records server IP and ignores submitted IP and untrusted forwarded header');
    $controller->setIpBlock(req(['blocked'=>true],$admin),'order',$order->id);
    $controller->setIpBlock(req(['blocked'=>true],$admin),'order',$order->id);
    check(BlockedIp::where('ip_address','192.0.2.45')->count()===1,'Repeated block requests are idempotent');
    $count=Order::count(); $stock=$product->fresh()->stock;
    foreach ([null,$customer] as $buyer) {
        try { $checkout->store(req($data,$buyer));throw new RuntimeException('Blocked order accepted'); }
        catch (Illuminate\Validation\ValidationException $e) { check(isset($e->errors()['phone']),'Blocked IP rejected for '.($buyer ? 'logged-in customer' : 'guest')); }
    }
    check(Order::count()===$count && $product->fresh()->stock===$stock,'Blocked requests create no orders and reserve no stock');
    $checkout->store(req($data,null,'2001:db8::45'));
    check(Order::latest('id')->first()->ip_address==='2001:db8::45','Other IP remains allowed and IPv6 is recorded');
    $controller->setIpBlock(req(['blocked'=>true],$admin),'order',Order::latest('id')->first()->id);
    try { $checkout->store(req($data,null,'2001:db8::45'));throw new RuntimeException('Blocked IPv6 accepted'); }
    catch (Illuminate\Validation\ValidationException $e) { check(isset($e->errors()['phone']),'IPv6 block enforced'); }
    $controller->setIpBlock(req(['blocked'=>false],$admin),'account',$customer->id);
    $checkout->store(req($data));
    check(Order::count()===$count+2,'Unblock restores checkout');
    try { $controller->setIpBlock(req(['blocked'=>true],$customer),'order',$order->id);throw new RuntimeException('Customer changed block'); }
    catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { check($e->getStatusCode()===403,'IP block requires customer-management permission'); }
    $order->update(['ip_address'=>null]);
    try { $controller->setIpBlock(req(['blocked'=>true],$admin),'order',$order->id);throw new RuntimeException('Unknown IP accepted'); }
    catch (Illuminate\Validation\ValidationException $e) { check(isset($e->errors()['ip_address']),'Historical orders without IP cannot block an unrelated address'); }
} finally { DB::rollBack(); }

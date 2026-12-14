<?php
namespace App\Http\Controllers;
use App\Models\IncompleteOrder;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
class IncompleteOrderController extends Controller {
    public function store(Request $request) {
        $data=$request->validate([
            'stage'=>'required|in:cart,checkout', 'customer_name'=>'nullable|string|max:160',
            'phone'=>'nullable|string|max:40','address'=>'nullable|string|max:2000',
            'items'=>'present|array|max:30','items.*.product_id'=>'required|integer|exists:products,id',
            'items.*.variant_id'=>'nullable|integer|exists:product_variants,id','items.*.quantity'=>'required|integer|min:1|max:100',
        ]);
        // Server-side tracking: remember what the customer typed so every Meta event carries it.
        $key=['session_key'=>IncompleteOrder::sessionKey($request)];
        if (!$data['items']) { IncompleteOrder::where($key)->delete(); return response()->noContent(); }
        $existing=IncompleteOrder::where($key)->first();
        $products=Product::with(['variants.color','variants.size'])->whereIn('id',array_column($data['items'],'product_id'))->get()->keyBy('id');
        $items=[]; $subtotal=0;
        foreach ($data['items'] as $item) {
            $product=$products[$item['product_id']];
            $variant=!empty($item['variant_id']) ? $product->variants->firstWhere('id',$item['variant_id']) : null;
            if (!empty($item['variant_id']) && !$variant) throw ValidationException::withMessages(['items'=>'Invalid product option.']);
            $price=(float)($variant ? $variant->price : ($product->sale_price > 0 ? $product->sale_price : $product->regular_price));
            $items[]=[...$item,'product_name'=>$product->name,'variant_name'=>$variant ? collect([$variant->color?->name,$variant->size?->name])->filter()->implode(' / ') : null,'unit_price'=>$price];
            $subtotal += $price*$item['quantity'];
        }
        $values=['items'=>$items,'subtotal'=>round($subtotal,2),'stage'=>$existing?->stage === 'checkout' ? 'checkout' : $data['stage']];
        foreach (['customer_name'=>'name','phone'=>'phone','address'=>'address'] as $field=>$profile) {
            $values[$field]=$data[$field] ?? $existing?->$field ?? $request->user()?->$profile;
        }
        IncompleteOrder::updateOrCreate($key,$values);
        return response()->noContent();
    }
    public function show(Request $request, IncompleteOrder $incompleteOrder) {
        abort_unless($request->user()->hasPermission('orders.manage'),403);
        return Inertia::render('IncompleteOrderDetails', ['record'=>$incompleteOrder->only([
            'id','customer_name','phone','address','items','subtotal','stage','created_at','updated_at',
        ])]);
    }
    public function index(Request $request) {
        abort_unless($request->user()->hasPermission('orders.manage'),403);
        $search=$request->validate(['search'=>'nullable|string|max:200'])['search'] ?? '';
        return Inertia::render('IncompleteOrders',['search'=>$search,'records'=>IncompleteOrder::when($search,fn($q)=>$q->where(fn($q)=>$q->where('customer_name','like','%'.$search.'%')->orWhere('phone','like','%'.$search.'%')))->latest('updated_at')->paginate(50)->withQueryString()]);
    }
    public function destroy(Request $request, IncompleteOrder $incompleteOrder) {
        abort_unless($request->user()->hasPermission('orders.manage'),403);
        $incompleteOrder->delete();
        return back()->with('success','Incomplete order deleted.');
    }
    public function destroyMany(Request $request) {
        abort_unless($request->user()->hasPermission('orders.manage'),403);
        $ids=$request->validate(['ids'=>'required|array|min:1|max:500','ids.*'=>'integer'])['ids'];
        $count=IncompleteOrder::whereIn('id',$ids)->delete();
        return back()->with('success',$count.' incomplete '.($count === 1 ? 'order' : 'orders').' deleted.');
    }
}

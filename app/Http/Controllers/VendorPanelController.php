<?php

namespace App\Http\Controllers;

use App\Models\MediaAsset;
use App\Models\Order;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorWithdrawal;
use App\Services\MediaLibrary;
use App\Services\VendorLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class VendorPanelController extends Controller
{
    private function vendor(Request $request): Vendor
    {
        return $request->user()->vendor;
    }

    public function dashboard(Request $request, VendorLedger $ledger)
    {
        $vendor = $this->vendor($request);
        $products = Product::where('vendor_id', $vendor->id)
            ->selectRaw('approval_status, COUNT(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        return Inertia::render('VendorDashboard', [
            'summary' => $ledger->summary($vendor),
            'products' => [
                'approved' => (int) ($products['approved'] ?? 0),
                'pending' => (int) ($products['pending'] ?? 0),
                'rejected' => (int) ($products['rejected'] ?? 0),
            ],
            'recentOrders' => $this->ordersQuery($vendor)->take(6)->get()->map(fn (Order $order) => $this->orderRow($order)),
        ]);
    }

    public function products(Request $request)
    {
        $vendor = $this->vendor($request);
        $filters = $request->validate([
            'search' => 'nullable|string|max:200',
            'approval' => 'nullable|in:pending,approved,rejected',
        ]);

        return Inertia::render('VendorProducts', [
            'records' => Product::with('category:id,name')
                ->where('vendor_id', $vendor->id)
                ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%'))
                ->when($filters['approval'] ?? null, fn ($query, $approval) => $query->where('approval_status', $approval))
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Product $product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category?->name,
                    'image' => $product->featured_image_one,
                    'regular_price' => (float) $product->regular_price,
                    'sale_price' => $product->sale_price !== null ? (float) $product->sale_price : null,
                    'stock' => $product->stock,
                    'status' => (bool) $product->status,
                    'approval_status' => $product->approval_status,
                    'approval_note' => $product->approval_note,
                    'updated_at' => $product->updated_at?->toIso8601String(),
                ]),
            'filters' => $filters,
        ]);
    }

    public function productForm(Request $request, ProductController $products, ?Product $product = null)
    {
        $this->ownProduct($request, $product);

        return Inertia::render('ProductForm', $products->formData($product) + ['vendorMode' => true]);
    }

    public function saveProduct(Request $request, ProductController $products, MediaLibrary $library, ?Product $product = null)
    {
        $this->ownProduct($request, $product);

        return $products->persist($request, $library, $product, $this->vendor($request));
    }

    public function destroyProduct(Request $request, ProductController $products, MediaLibrary $library, Product $product)
    {
        $this->ownProduct($request, $product);
        $products->remove($product, $library);

        return redirect('/vendor/products')->with('success', 'Product deleted.');
    }

    public function mediaLibrary(Request $request)
    {
        $vendor = $this->vendor($request);
        $filters = $request->validate(['search' => 'nullable|string|max:200', 'page' => 'nullable|integer|min:1']);

        return response()->json(
            MediaAsset::where('created_by', $vendor->user_id)
                ->where('mime_type', 'like', 'image/%')
                ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('original_name', 'like', '%'.$search.'%'))
                ->latest('id')
                ->paginate(40)
                ->through(fn (MediaAsset $asset) => $this->assetData($asset)),
        );
    }

    public function uploadMedia(Request $request, MediaLibrary $library)
    {
        $data = $request->validate(['file' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240']);
        $asset = $library->store($data['file'], $request->user()->id);

        return response()->json(['data' => $this->assetData($asset)], 201);
    }

    public function orders(Request $request)
    {
        $vendor = $this->vendor($request);
        $filters = $request->validate(['status' => 'nullable|string|max:24']);

        return Inertia::render('VendorOrders', [
            'records' => $this->ordersQuery($vendor)
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Order $order) => $this->orderRow($order)),
            'filters' => $filters,
        ]);
    }

    public function showOrder(Request $request, Order $order)
    {
        $vendor = $this->vendor($request);
        $items = $order->items()->where('vendor_id', $vendor->id)->get();
        abort_if($items->isEmpty(), 404);

        return Inertia::render('VendorOrderDetails', [
            'order' => [
                'id' => $order->id,
                'number' => 10000 + $order->id,
                'status' => $order->status,
                'customer_name' => $order->customer_name,
                'area' => $order->area,
                'payment_method' => $order->payment_method,
                'created_at' => $order->created_at?->toIso8601String(),
            ],
            'items' => $items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->product_name,
                'variant' => $item->variant_name,
                'unit_price' => (float) $item->unit_price,
                'quantity' => $item->quantity,
                'total' => (float) $item->total,
                'commission_rate' => (float) $item->commission_rate,
                'commission_amount' => (float) $item->commission_amount,
                'vendor_earning' => (float) $item->vendor_earning,
            ]),
        ]);
    }

    public function earnings(Request $request, VendorLedger $ledger)
    {
        $vendor = $this->vendor($request);

        return Inertia::render('VendorEarnings', [
            'summary' => $ledger->summary($vendor),
            'commissionRate' => (float) $vendor->commission_rate,
            'payout' => $vendor->only(['payout_method', 'payout_account_name', 'payout_account_number']),
            'methods' => Vendor::PAYOUT_METHODS,
            'withdrawals' => $vendor->withdrawals()->latest('id')->paginate(15)->through(fn (VendorWithdrawal $withdrawal) => [
                'id' => $withdrawal->id,
                'amount' => (float) $withdrawal->amount,
                'method' => $withdrawal->method,
                'account_name' => $withdrawal->account_name,
                'account_number' => $withdrawal->account_number,
                'vendor_note' => $withdrawal->vendor_note,
                'status' => $withdrawal->status,
                'admin_note' => $withdrawal->admin_note,
                'transaction_reference' => $withdrawal->transaction_reference,
                'created_at' => $withdrawal->created_at?->toIso8601String(),
                'processed_at' => $withdrawal->processed_at?->toIso8601String(),
            ]),
        ]);
    }

    public function requestWithdrawal(Request $request, VendorLedger $ledger)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:100|max:9999999999.99',
            'method' => ['required', Rule::in(Vendor::PAYOUT_METHODS)],
            'account_name' => 'required|string|max:120',
            'account_number' => 'required|string|max:60',
            'vendor_note' => 'nullable|string|max:500',
        ], ['amount.min' => 'The minimum withdrawal is ৳100.']);

        DB::transaction(function () use ($request, $data, $ledger) {
            // Lock the vendor row so two requests at once cannot overdraw the balance.
            $vendor = Vendor::whereKey($this->vendor($request)->id)->lockForUpdate()->first();
            $available = $ledger->summary($vendor)['available'];
            if ((float) $data['amount'] > $available) {
                throw ValidationException::withMessages(['amount' => 'You can withdraw up to ৳'.number_format($available, 2).'.']);
            }
            $vendor->withdrawals()->create($data);
        });

        return back()->with('success', 'Withdrawal request sent to the admin.');
    }

    public function profile(Request $request)
    {
        $vendor = $this->vendor($request);

        return Inertia::render('VendorProfile', [
            'vendor' => $vendor->only(['shop_name', 'slug', 'phone', 'address', 'description', 'payout_method', 'payout_account_name', 'payout_account_number', 'payout_details', 'status']) + [
                'commission_rate' => (float) $vendor->commission_rate,
                'approved_at' => $vendor->approved_at?->toIso8601String(),
            ],
            'owner' => $request->user()->only(['name', 'email']),
            'methods' => Vendor::PAYOUT_METHODS,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $vendor = $this->vendor($request);
        $user = $request->user();
        $data = $request->validate([
            'shop_name' => 'required|string|max:120',
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]{8,30}$/'],
            'address' => 'required|string|max:500',
            'description' => 'nullable|string|max:2000',
            'payout_method' => ['nullable', Rule::in(Vendor::PAYOUT_METHODS)],
            'payout_account_name' => 'nullable|required_with:payout_method|string|max:120',
            'payout_account_number' => 'nullable|required_with:payout_method|string|max:60',
            'payout_details' => 'nullable|string|max:500',
        ], ['phone.regex' => 'Enter a valid phone number.']);

        DB::transaction(function () use ($vendor, $user, $data) {
            if ($data['email'] !== $user->email) {
                $user->email_verified_at = null;
            }
            $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'address' => $data['address']])->save();
            $vendor->fill(collect($data)->except(['name', 'email'])->all());
            if ($vendor->isDirty('shop_name')) {
                $vendor->slug = Vendor::uniqueSlug($data['shop_name'], $vendor->id);
            }
            $vendor->save();
        });

        return back()->with('success', 'Shop profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->mixedCase()->numbers()],
        ]);
        $request->user()->update(['password' => Hash::make($data['password'])]);
        $request->session()->regenerate();

        return back()->with('success', 'Password updated successfully.');
    }

    private function ownProduct(Request $request, ?Product $product): void
    {
        abort_if($product && (int) $product->vendor_id !== (int) $this->vendor($request)->id, 404);
    }

    private function ordersQuery(Vendor $vendor)
    {
        return Order::whereHas('items', fn ($query) => $query->where('vendor_id', $vendor->id))
            ->with(['items' => fn ($query) => $query->where('vendor_id', $vendor->id)])
            ->latest('id');
    }

    private function orderRow(Order $order): array
    {
        return [
            'id' => $order->id,
            'number' => 10000 + $order->id,
            'customer_name' => $order->customer_name,
            'status' => $order->status,
            'items' => $order->items->sum('quantity'),
            'total' => round((float) $order->items->sum('total'), 2),
            'earning' => round((float) $order->items->sum('vendor_earning'), 2),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }

    private function assetData(MediaAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'url' => Storage::disk($asset->disk)->url($asset->path),
            'name' => $asset->original_name,
            'is_image' => str_starts_with((string) $asset->mime_type, 'image/'),
        ];
    }
}

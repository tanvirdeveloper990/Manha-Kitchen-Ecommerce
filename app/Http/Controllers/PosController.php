<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CatalogAttribute;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Order;
use App\Models\PosHold;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\VendorCommission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PosController extends Controller
{
    public const WALK_IN = 'Walk-In Customer';

    private const DEFAULT_TABLES = ['Table 1', 'Table 2', 'Table 3', 'Table 4', 'Table 5', 'Table 6'];

    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()->hasPermission('pos.manage'), 403);
    }

    private function register(Request $request): CashRegister
    {
        return CashRegister::openFor($request->user())
            ?? throw ValidationException::withMessages(['register' => 'Open the cash register first.']);
    }

    public function index(Request $request)
    {
        $this->authorizeAccess($request);
        $settings = SiteSetting::current();
        $active = fn ($query) => $query->where('status', true)->where('approval_status', 'approved');

        return Inertia::render('Pos', [
            'store' => [
                'name' => $settings['company_name'] ?? 'Store',
                'logo' => $settings['header_logo'] ?? null,
                'address' => $settings['address'] ?? null,
                'phone' => $settings['phone_one'] ?? null,
            ],
            'categories' => Category::where('is_active', true)->withCount(['products' => $active])->orderBy('serial')->orderBy('id')->get(['id', 'name', 'image']),
            'brands' => CatalogAttribute::where('type', 'brands')->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                ->map(fn ($brand) => ['id' => $brand->id, 'name' => $brand->name, 'products_count' => Product::where('brand_id', $brand->id)->where($active)->count()]),
            'staff' => User::where('is_admin', true)->orderBy('name')->get(['id', 'name']),
            'tables' => array_values(array_filter($settings['pos_tables'] ?? self::DEFAULT_TABLES)),
            'expenseCategories' => Expense::CATEGORIES,
            'register' => CashRegister::openFor($request->user())?->summary(),
        ]);
    }

    public function products(Request $request)
    {
        $this->authorizeAccess($request);
        $filters = $request->validate([
            'search' => 'nullable|string|max:120',
            'code' => 'nullable|string|max:60',
            'category_id' => 'nullable|integer',
            'brand_id' => 'nullable|integer',
            'featured' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = Product::with(['category:id,name', 'variants.color:id,name', 'variants.size:id,name', 'images:id,product_id,path'])
            ->where('status', true)
            ->where('approval_status', 'approved');

        // A barcode scan is an exact SKU match.
        if (! empty($filters['code'])) {
            $product = (clone $query)->where('sku', $filters['code'])->first();

            return response()->json(['product' => $product ? $this->productData($product) : null]);
        }

        return response()->json(
            $query
                ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('sku', 'like', $search.'%')))
                ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
                ->when($filters['brand_id'] ?? null, fn ($q, $id) => $q->where('brand_id', $id))
                ->when($filters['featured'] ?? false, fn ($q) => $q->where('new_arrival', true))
                ->orderByRaw('stock > 0 DESC')
                ->latest('id')
                ->paginate(24)
                ->through(fn (Product $product) => $this->productData($product)),
        );
    }

    public function customers(Request $request)
    {
        $this->authorizeAccess($request);
        $term = trim((string) ($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? ''));

        $accounts = User::where('is_admin', false)->whereDoesntHave('vendor')
            ->when($term, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%$term%")->orWhere('phone', 'like', "%$term%")->orWhere('email', 'like', "%$term%")))
            ->latest('id')->limit(8)->get(['id', 'name', 'phone', 'email', 'address'])
            ->map(fn ($user) => ['user_id' => $user->id, 'name' => $user->name, 'phone' => $user->phone, 'email' => $user->email, 'address' => $user->address, 'type' => 'Account']);

        // Earlier shoppers who never made an account, found by name or phone.
        $guests = Order::whereNull('customer_id')->where('customer_name', '!=', self::WALK_IN)->where('phone', '!=', '')
            ->when($term, fn ($q) => $q->where(fn ($q) => $q->where('customer_name', 'like', "%$term%")->orWhere('phone', 'like', "%$term%")))
            ->latest('id')->limit(30)->get(['customer_name', 'phone', 'email', 'address'])
            ->unique('phone')->take(8)
            ->map(fn ($order) => ['user_id' => null, 'name' => $order->customer_name, 'phone' => $order->phone, 'email' => $order->email, 'address' => $order->address, 'type' => 'Guest']);

        return response()->json($accounts->concat($guests)->values());
    }

    public function openRegister(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate(['opening_cash' => 'required|numeric|min:0|max:9999999']);
        abort_if(CashRegister::openFor($request->user()), 422, 'A register is already open.');
        $register = CashRegister::create(['user_id' => $request->user()->id, 'opening_cash' => $data['opening_cash'], 'opened_at' => now()]);

        return response()->json(['register' => $register->summary()]);
    }

    public function registerDetails(Request $request)
    {
        $this->authorizeAccess($request);
        $register = $this->register($request);

        return response()->json([
            'register' => $register->summary(),
            'expenses' => Expense::where('cash_register_id', $register->id)->latest('id')->get(['id', 'category', 'amount', 'note', 'created_at']),
        ]);
    }

    public function closeRegister(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate(['counted_cash' => 'required|numeric|min:0|max:99999999', 'closing_note' => 'nullable|string|max:500']);
        $register = $this->register($request);
        $summary = $register->summary();
        $register->forceFill([
            'expected_cash' => $summary['expected_cash'],
            'counted_cash' => $data['counted_cash'],
            'closing_note' => $data['closing_note'] ?? null,
            'status' => 'closed',
            'closed_at' => now(),
        ])->save();

        return response()->json(['register' => $register->summary() + ['difference' => round((float) $data['counted_cash'] - $summary['expected_cash'], 2)]]);
    }

    public function addExpense(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate([
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'amount' => 'required|numeric|min:1|max:9999999',
            'note' => 'nullable|string|max:500',
        ]);
        $register = $this->register($request);
        $summary = $register->summary();
        if ((float) $data['amount'] > $summary['expected_cash']) {
            throw ValidationException::withMessages(['amount' => 'Only ৳'.number_format($summary['expected_cash'], 2).' is in the drawer.']);
        }
        DB::transaction(function () use ($request, $register, $data) {
            $expense = Expense::create($data + ['cash_register_id' => $register->id, 'user_id' => $request->user()->id, 'expense_date' => today()]);
            $register->transactions()->create(['type' => 'expense', 'amount' => $expense->amount, 'expense_id' => $expense->id]);
        });

        return response()->json(['register' => $register->fresh()->summary()]);
    }

    public function sell(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $this->validateCart($request, [
            'cash_tendered' => 'required|numeric|min:0|max:99999999',
            'hold_id' => 'nullable|integer|exists:pos_holds,id',
        ]);
        $register = $this->register($request);

        $order = DB::transaction(function () use ($request, $data, $register) {
            $lines = $this->priceLines($data['items'], true);
            [$subtotal, $discount, $total] = $this->totals($lines, $data);
            if ((float) $data['cash_tendered'] + 0.001 < $total) {
                throw ValidationException::withMessages(['cash_tendered' => 'Cash received is less than the total ৳'.number_format($total, 2).'.']);
            }
            $customer = $data['customer'] ?? [];
            $order = Order::create([
                'source' => 'pos',
                'cash_register_id' => $register->id,
                'created_by' => $request->user()->id,
                'ip_address' => $request->ip(),
                'customer_id' => $customer['user_id'] ?? null,
                'customer_name' => $customer['name'] ?? self::WALK_IN,
                'phone' => $customer['phone'] ?? '',
                'email' => $customer['email'] ?? null,
                'address' => $customer['address'] ?? 'Counter sale',
                'area' => 'pos',
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'status' => 'completed',
                'customer_note' => $data['note'] ?? null,
                'table_name' => $data['table_name'] ?? null,
                'service_staff_id' => $data['service_staff_id'] ?? null,
                'kitchen_order' => (bool) ($data['kitchen_order'] ?? false),
                'subtotal' => $subtotal,
                'delivery_fee' => 0,
                'discount_amount' => $discount,
                'coupon_discount' => 0,
                'gift_card_discount' => 0,
                'total' => $total,
                'cash_tendered' => $data['cash_tendered'],
                'change_due' => round((float) $data['cash_tendered'] - $total, 2),
                'stock_reserved' => true,
            ]);
            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'variant_id' => $line['variant']?->id,
                    'product_name' => $line['product']->name,
                    'variant_name' => $line['variant_name'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'total' => $line['total'],
                    ...VendorCommission::lineFields($line['product'], $line['total']),
                ]);
                ($line['variant'] ?? $line['product'])->decrement('stock', $line['quantity']);
            }
            $register->transactions()->create(['type' => 'sale', 'amount' => $total, 'order_id' => $order->id]);
            if (! empty($data['hold_id'])) {
                PosHold::whereKey($data['hold_id'])->delete();
            }

            return $order;
        });

        return response()->json([
            'order' => ['id' => $order->id, 'number' => 10000 + $order->id, 'total' => (float) $order->total, 'change_due' => (float) $order->change_due],
            'receipt_url' => "/admin/pos/sales/{$order->id}/receipt",
            'kitchen_url' => $order->kitchen_order ? "/admin/pos/sales/{$order->id}/kitchen" : null,
            'register' => $register->fresh()->summary(),
        ]);
    }

    public function saveHold(Request $request, ?PosHold $hold = null)
    {
        $this->authorizeAccess($request);
        $data = $this->validateCart($request, ['type' => ['required', Rule::in(PosHold::TYPES)]]);
        $lines = $this->priceLines($data['items'], false);
        [, , $total] = $this->totals($lines, $data);
        $fields = [
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'customer' => $data['customer'] ?? ['name' => self::WALK_IN],
            'table_name' => $data['table_name'] ?? null,
            'service_staff_id' => $data['service_staff_id'] ?? null,
            'kitchen_order' => (bool) ($data['kitchen_order'] ?? false),
            'items' => array_map(fn ($line) => [
                'product_id' => $line['product']->id,
                'variant_id' => $line['variant']?->id,
                'name' => $line['product']->name,
                'variant_name' => $line['variant_name'],
                'sku' => $line['product']->sku,
                'unit_price' => $line['unit_price'],
                'quantity' => $line['quantity'],
                'total' => $line['total'],
            ], $lines),
            'discount_type' => $data['discount_type'] ?? 'fixed',
            'discount_value' => $data['discount_value'] ?? 0,
            'total' => $total,
            'note' => $data['note'] ?? null,
        ];

        $hold = DB::transaction(function () use ($hold, $fields) {
            if ($hold) {
                $prefix = ['draft' => 'D', 'quotation' => 'Q', 'suspended' => 'S'][$fields['type']];
                $hold->fill($fields + ['reference' => $prefix.'-'.str_pad((string) $hold->id, 5, '0', STR_PAD_LEFT)])->save();

                return $hold;
            }
            $hold = PosHold::create($fields + ['reference' => 'TMP-'.uniqid()]);
            $prefix = ['draft' => 'D', 'quotation' => 'Q', 'suspended' => 'S'][$fields['type']];
            $hold->update(['reference' => $prefix.'-'.str_pad((string) $hold->id, 5, '0', STR_PAD_LEFT)]);

            return $hold;
        });

        return response()->json([
            'hold' => ['id' => $hold->id, 'reference' => $hold->reference, 'type' => $hold->type],
            'print_url' => $hold->type === 'quotation' ? "/admin/pos/holds/{$hold->id}/print" : null,
        ]);
    }

    public function showHold(Request $request, PosHold $hold)
    {
        $this->authorizeAccess($request);

        // Prices and stock are refreshed from the catalog when a held cart is opened again.
        $products = Product::with(['variants.color:id,name', 'variants.size:id,name', 'category:id,name', 'images:id,product_id,path'])
            ->whereIn('id', collect($hold->items)->pluck('product_id'))->get()->keyBy('id');
        $items = collect($hold->items)->map(function ($item) use ($products) {
            $product = $products->get($item['product_id']);
            if (! $product || ! $product->status || $product->approval_status !== 'approved') {
                return null;
            }

            return ['product' => $this->productData($product), 'variant_id' => $item['variant_id'], 'variant_name' => $item['variant_name'], 'unit_price' => (float) $item['unit_price'], 'quantity' => (int) $item['quantity']];
        })->filter()->values();

        return response()->json([
            'hold' => $hold->only(['id', 'type', 'reference', 'customer', 'table_name', 'service_staff_id', 'kitchen_order', 'discount_type', 'note']) + ['discount_value' => (float) $hold->discount_value],
            'items' => $items,
            'skipped' => count($hold->items) - $items->count(),
        ]);
    }

    public function deleteHold(Request $request, PosHold $hold)
    {
        $this->authorizeAccess($request);
        $hold->delete();

        return response()->json(['deleted' => true]);
    }

    public function transactions(Request $request)
    {
        $this->authorizeAccess($request);
        $filters = $request->validate(['type' => ['required', Rule::in(['sales', ...PosHold::TYPES])], 'date' => 'nullable|date']);
        if ($filters['type'] !== 'sales') {
            return response()->json(PosHold::with('user:id,name')->where('type', $filters['type'])->latest('id')->limit(50)->get()
                ->map(fn (PosHold $hold) => [
                    'id' => $hold->id, 'reference' => $hold->reference, 'customer' => $hold->customer['name'] ?? self::WALK_IN,
                    'items' => collect($hold->items)->sum('quantity'), 'total' => (float) $hold->total, 'note' => $hold->note,
                    'by' => $hold->user?->name, 'created_at' => $hold->updated_at?->toIso8601String(),
                ]));
        }

        return response()->json(Order::with('cashier:id,name')->withSum('items as quantity', 'quantity')->where('source', 'pos')
            ->whereDate('created_at', $filters['date'] ?? today())->latest('id')->limit(100)->get()
            ->map(fn (Order $order) => [
                'id' => $order->id, 'reference' => '#'.(10000 + $order->id), 'customer' => $order->customer_name,
                'items' => (int) $order->quantity, 'total' => (float) $order->total, 'status' => $order->status,
                'by' => $order->cashier?->name, 'created_at' => $order->created_at?->toIso8601String(),
            ]));
    }

    public function returnSale(Request $request, Order $order)
    {
        $this->authorizeAccess($request);
        $register = $this->register($request);
        abort_unless($order->source === 'pos', 404);

        DB::transaction(function () use ($order, $register) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'cancelled') {
                throw ValidationException::withMessages(['order' => 'This sale was already returned.']);
            }
            if ($register->summary()['expected_cash'] + 0.001 < (float) $order->total) {
                throw ValidationException::withMessages(['order' => 'Not enough cash in the drawer to refund this sale.']);
            }
            if ($order->stock_reserved) {
                foreach ($order->items as $item) {
                    $owner = $item->variant_id ? ProductVariant::find($item->variant_id) : Product::find($item->product_id);
                    $owner?->increment('stock', $item->quantity);
                }
            }
            $order->forceFill(['status' => 'cancelled', 'payment_status' => 'refunded', 'stock_reserved' => false])->save();
            $register->transactions()->create(['type' => 'refund', 'amount' => $order->total, 'order_id' => $order->id]);
        });

        return response()->json(['register' => $register->fresh()->summary()]);
    }

    public function receipt(Request $request, Order $order)
    {
        $this->authorizeAccess($request);
        $order->load(['items', 'cashier:id,name', 'serviceStaff:id,name']);

        return view('pos.print', ['mode' => 'receipt', 'store' => SiteSetting::current(), 'order' => $order, 'items' => $order->items]);
    }

    public function kitchen(Request $request, Order $order)
    {
        $this->authorizeAccess($request);
        $order->load(['items', 'serviceStaff:id,name']);

        return view('pos.print', ['mode' => 'kitchen', 'store' => SiteSetting::current(), 'order' => $order, 'items' => $order->items]);
    }

    public function printHold(Request $request, PosHold $hold)
    {
        $this->authorizeAccess($request);
        $hold->load(['user:id,name', 'serviceStaff:id,name']);

        return view('pos.document-a4', ['store' => SiteSetting::current(), 'hold' => $hold, 'items' => collect($hold->items)->map(fn ($item) => (object) [
            'product_name' => $item['name'], 'variant_name' => $item['variant_name'], 'unit_price' => $item['unit_price'], 'quantity' => $item['quantity'], 'total' => $item['total'],
        ])]);
    }

    private function validateCart(Request $request, array $extra): array
    {
        return $request->validate($extra + [
            'customer' => 'nullable|array',
            'customer.user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_admin', false)],
            'customer.name' => 'nullable|string|max:160',
            'customer.phone' => 'nullable|string|max:40',
            'customer.email' => 'nullable|email|max:255',
            'customer.address' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required|integer',
            'items.*.variant_id' => 'nullable|integer',
            'items.*.quantity' => 'required|integer|min:1|max:9999',
            'items.*.unit_price' => 'required|numeric|min:0|max:9999999',
            'discount_type' => 'nullable|in:fixed,percent',
            'discount_value' => 'nullable|numeric|min:0|max:9999999',
            'table_name' => 'nullable|string|max:60',
            'service_staff_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_admin', true)],
            'kitchen_order' => 'nullable|boolean',
            'note' => 'nullable|string|max:500',
        ], ['items.required' => 'Add at least one product to the cart.']);
    }

    /** Checks each line against the catalog. When selling, rows are locked and stock is enforced. */
    private function priceLines(array $items, bool $selling): array
    {
        $productQuery = Product::whereIn('id', collect($items)->pluck('product_id'));
        $variantQuery = ProductVariant::with(['color:id,name', 'size:id,name'])->whereIn('id', collect($items)->pluck('variant_id')->filter());
        $products = ($selling ? $productQuery->lockForUpdate() : $productQuery)->get()->keyBy('id');
        $variants = ($selling ? $variantQuery->lockForUpdate() : $variantQuery)->get()->keyBy('id');
        $seen = [];
        $lines = [];

        foreach ($items as $index => $item) {
            $product = $products->get($item['product_id']);
            if (! $product || ! $product->status || $product->approval_status !== 'approved') {
                throw ValidationException::withMessages(["items.$index.product_id" => 'A product in the cart is no longer available.']);
            }
            $variant = ! empty($item['variant_id']) ? $variants->get($item['variant_id']) : null;
            if ((! empty($item['variant_id']) && (! $variant || $variant->product_id !== $product->id))
                || (! $variant && $product->variants()->exists())) {
                throw ValidationException::withMessages(["items.$index.variant_id" => 'Choose a size or colour for '.$product->name.'.']);
            }
            $key = $product->id.'-'.($variant?->id ?? 0);
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(["items.$index.product_id" => $product->name.' is in the cart twice.']);
            }
            $seen[$key] = true;
            $stock = ($variant ?? $product)->stock;
            if ($selling && $stock < $item['quantity']) {
                throw ValidationException::withMessages(["items.$index.quantity" => $product->name.' has only '.$stock.' in stock.']);
            }
            $unitPrice = round((float) $item['unit_price'], 2);
            $lines[] = [
                'product' => $product,
                'variant' => $variant,
                'variant_name' => $variant ? collect([$variant->color?->name, $variant->size?->name])->filter()->implode(' / ') : null,
                'unit_price' => $unitPrice,
                'quantity' => (int) $item['quantity'],
                'total' => round($unitPrice * $item['quantity'], 2),
            ];
        }

        return $lines;
    }

    private function totals(array $lines, array $data): array
    {
        $subtotal = round(array_sum(array_column($lines, 'total')), 2);
        $value = (float) ($data['discount_value'] ?? 0);
        if (($data['discount_type'] ?? 'fixed') === 'percent' && $value > 100) {
            throw ValidationException::withMessages(['discount_value' => 'A percentage discount cannot be more than 100%.']);
        }
        $discount = round(($data['discount_type'] ?? 'fixed') === 'percent' ? $subtotal * $value / 100 : $value, 2);
        if ($discount > $subtotal) {
            throw ValidationException::withMessages(['discount_value' => 'The discount cannot be more than the subtotal.']);
        }

        return [$subtotal, $discount, round($subtotal - $discount, 2)];
    }

    private function productData(Product $product): array
    {
        $variants = $product->variants->map(fn (ProductVariant $variant) => [
            'id' => $variant->id,
            'label' => collect([$variant->color?->name, $variant->size?->name])->filter()->implode(' / ') ?: 'Option '.$variant->id,
            'price' => (float) $variant->price,
            'stock' => (int) $variant->stock,
        ])->values();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'category' => $product->category?->name,
            'image' => $product->featured_image_one ?: $product->images->first()?->path ?: $product->featured_image_two,
            'price' => (float) ($product->sale_price !== null && $product->sale_price > 0 ? $product->sale_price : $product->regular_price),
            'regular_price' => (float) $product->regular_price,
            'stock' => $variants->isNotEmpty() ? (int) $variants->sum('stock') : (int) $product->stock,
            'unit' => $product->unit ?: 'Pc(s)',
            'variants' => $variants,
        ];
    }
}

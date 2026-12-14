<?php
// End-to-end checks for the POS. Everything runs in a transaction and is rolled back.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\PosController;
use App\Models\CashRegister;
use App\Models\Order;
use App\Models\PosHold;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

function check($ok, $message) { if (! $ok) throw new RuntimeException('FAIL: '.$message); echo "PASS: $message\n"; }
function req($data = [], $user = null, $method = 'POST') {
    global $app;
    $request = Request::create('/admin/pos', $method, $data);
    $request->setLaravelSession($app->make('session.store'));
    $app->instance('request', $request);
    $request->setUserResolver(fn () => $user);
    return $request;
}
function rejects(callable $action, $message) {
    try { $action(); } catch (ValidationException $e) { check(true, $message.' ('.collect($e->errors())->flatten()->first().')'); return; }
    throw new RuntimeException('FAIL: expected validation error: '.$message);
}
function json($response) { return $response->getData(true); }

DB::beginTransaction();
try {
    $tag = 'pos-test-'.bin2hex(random_bytes(4));
    $cashier = User::forceCreate(['name' => 'Cashier fixture', 'email' => $tag.'@example.test', 'password' => bcrypt('x'), 'is_admin' => true, 'is_super_admin' => true]);
    $category = App\Models\Category::firstOrFail();
    $shirt = Product::create(['name' => $tag.' Shirt', 'category_id' => $category->id, 'regular_price' => 1200, 'sale_price' => 1000, 'stock' => 5, 'status' => true]);
    $shirt->forceFill(['sku' => strtoupper($tag).'-1'])->save();
    $kurti = Product::create(['name' => $tag.' Kurti', 'category_id' => $category->id, 'regular_price' => 800, 'stock' => 0, 'status' => true]);
    $sized = Product::create(['name' => $tag.' Sized', 'category_id' => $category->id, 'regular_price' => 500, 'stock' => 0, 'status' => true]);
    $variant = $sized->variants()->create(['stock' => 3, 'price' => 550]);
    $pos = new PosController;

    // Page and catalog
    $page = $pos->index(req([], $cashier, 'GET'));
    $props = (new ReflectionProperty($page, 'props'))->getValue($page);
    check($props['register'] === null && count($props['tables']) > 0, 'POS opens without a register and lists tables, staff and categories');
    $scan = json($pos->products(req(['code' => $shirt->sku], $cashier, 'GET')));
    check($scan['product']['id'] === $shirt->id && $scan['product']['price'] == 1000.0, 'Barcode/SKU scan finds the exact product with its sale price');
    $found = json($pos->products(req(['search' => $tag], $cashier, 'GET')));
    check($found['total'] === 3 && $found['data'][0]['stock'] > 0, 'Search lists matching products, in-stock first');

    // Register is required
    $cart = ['items' => [['product_id' => $shirt->id, 'quantity' => 2, 'unit_price' => 1000]], 'cash_tendered' => 2000];
    rejects(fn () => $pos->sell(req($cart, $cashier)), 'Selling without an open register is refused');
    $register = json($pos->openRegister(req(['opening_cash' => 500], $cashier)))['register'];
    check($register['expected_cash'] == 500.0, 'Register opens with ৳500 float');

    // Sales
    rejects(fn () => $pos->sell(req(['cash_tendered' => 1000] + $cart, $cashier)), 'Cash less than the total is refused');
    rejects(fn () => $pos->sell(req(['items' => [['product_id' => $kurti->id, 'quantity' => 1, 'unit_price' => 800]], 'cash_tendered' => 1000], $cashier)), 'Out-of-stock product cannot be sold');
    rejects(fn () => $pos->sell(req(['items' => [['product_id' => $sized->id, 'quantity' => 1, 'unit_price' => 500]], 'cash_tendered' => 1000], $cashier)), 'Product with sizes needs a chosen option');
    rejects(fn () => $pos->sell(req(['discount_type' => 'fixed', 'discount_value' => 5000] + $cart, $cashier)), 'Discount larger than the subtotal is refused');

    $sale = json($pos->sell(req([
        'items' => [['product_id' => $shirt->id, 'quantity' => 2, 'unit_price' => 1000], ['product_id' => $sized->id, 'variant_id' => $variant->id, 'quantity' => 1, 'unit_price' => 550]],
        'discount_type' => 'percent', 'discount_value' => 10, 'cash_tendered' => 3000,
        'customer' => ['name' => 'Rafiq', 'phone' => '01711112222'], 'table_name' => 'Table 2', 'service_staff_id' => $cashier->id, 'kitchen_order' => true,
    ], $cashier)));
    $order = Order::findOrFail($sale['order']['id']);
    check($order->source === 'pos' && $order->status === 'completed' && $order->payment_status === 'paid', 'Sale is saved as a paid, completed POS order');
    check((float) $order->subtotal == 2550.0 && (float) $order->discount_amount == 255.0 && (float) $order->total == 2295.0, 'Totals: ৳2550 − 10% = ৳2295');
    check((float) $order->change_due == 705.0 && $sale['order']['change_due'] == 705.0, 'Change of ৳705 is calculated');
    check($shirt->fresh()->stock === 3 && $variant->fresh()->stock === 2, 'Stock goes down for the product and the chosen size');
    check($order->table_name === 'Table 2' && $order->kitchen_order && $sale['kitchen_url'] !== null, 'Table, service staff and kitchen ticket are kept');
    check($sale['register']['expected_cash'] == 2795.0, 'Drawer now expects ৳500 + ৳2295 = ৳2795');
    $receipt = $pos->receipt(req([], $cashier, 'GET'), $order)->render();
    check(str_contains($receipt, '#'.(10000 + $order->id)) && str_contains($receipt, '705.00'), 'Receipt shows the order number and change');
    check(str_contains($pos->kitchen(req([], $cashier, 'GET'), $order)->render(), 'Kitchen order'), 'Kitchen ticket prints');
    rejects(fn () => $pos->sell(req(['items' => [['product_id' => $shirt->id, 'quantity' => 9, 'unit_price' => 1000]], 'cash_tendered' => 9000], $cashier)), 'Selling more than the stock left is refused');

    // Holds
    $hold = json($pos->saveHold(req(['type' => 'quotation', 'items' => [['product_id' => $shirt->id, 'quantity' => 1, 'unit_price' => 950]], 'customer' => ['name' => 'Quote buyer']], $cashier)));
    check(str_starts_with($hold['hold']['reference'], 'Q-') && $hold['print_url'] !== null, 'Quotation is saved with a Q- reference and can be printed');
    check($shirt->fresh()->stock === 3, 'Saving a quotation does not touch stock');
    $holdModel = PosHold::findOrFail($hold['hold']['id']);
    check(str_contains($pos->printHold(req([], $cashier, 'GET'), $holdModel)->render(), 'Quotation'), 'Quotation print page renders');
    $loaded = json($pos->showHold(req([], $cashier, 'GET'), $holdModel));
    check($loaded['items'][0]['unit_price'] == 950.0 && $loaded['hold']['customer']['name'] === 'Quote buyer', 'Held cart opens again with its items and customer');
    $suspended = json($pos->saveHold(req(['type' => 'suspended', 'items' => [['product_id' => $shirt->id, 'quantity' => 1, 'unit_price' => 1000]], 'note' => 'back at 5'], $cashier)));
    json($pos->sell(req(['items' => [['product_id' => $shirt->id, 'quantity' => 1, 'unit_price' => 1000]], 'cash_tendered' => 1000, 'hold_id' => $suspended['hold']['id']], $cashier)));
    check(! PosHold::whereKey($suspended['hold']['id'])->exists() && $shirt->fresh()->stock === 2, 'Finishing a suspended sale removes it from the list');
    $list = json($pos->transactions(req(['type' => 'sales'], $cashier, 'GET')));
    check(count($list) === 2, "Today's sales list shows both sales");

    // Expense, return, close
    rejects(fn () => $pos->addExpense(req(['category' => 'Transport', 'amount' => 999999], $cashier)), 'Expense larger than the drawer is refused');
    $afterExpense = json($pos->addExpense(req(['category' => 'Transport', 'amount' => 200, 'note' => 'Rickshaw'], $cashier)))['register'];
    check($afterExpense['expenses'] == 200.0 && $afterExpense['expected_cash'] == 3595.0, 'Expense of ৳200 is taken from the drawer (৳3595 left)');
    $returned = json($pos->returnSale(req([], $cashier), $order))['register'];
    check($order->fresh()->status === 'cancelled' && $order->fresh()->payment_status === 'refunded', 'Returned sale is cancelled and marked refunded');
    check($shirt->fresh()->stock === 4 && $variant->fresh()->stock === 3, 'Returned items go back to stock');
    check($returned['refunds'] == 2295.0 && $returned['expected_cash'] == 1300.0, 'Refund of ৳2295 leaves ৳1300 in the drawer');
    rejects(fn () => $pos->returnSale(req([], $cashier), $order), 'A sale cannot be returned twice');
    $closed = json($pos->closeRegister(req(['counted_cash' => 1250, 'closing_note' => 'short 50'], $cashier)))['register'];
    check($closed['status'] === 'closed' && $closed['difference'] == -50.0, 'Closing with ৳1250 counted reports ৳50 short');
    check(CashRegister::openFor($cashier) === null, 'No register is open after closing');

    echo "\nAll POS checks passed.\n";
} finally {
    DB::rollBack();
}

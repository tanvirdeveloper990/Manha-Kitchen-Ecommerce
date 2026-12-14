<?php
// End-to-end checks for the vendor marketplace. Everything runs in a transaction and is rolled back.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\AdminVendorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\VendorAuthController;
use App\Http\Controllers\VendorPanelController;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\MediaLibrary;
use App\Services\VendorLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

function check($ok, $message) { if (! $ok) throw new RuntimeException('FAIL: '.$message); echo "PASS: $message\n"; }
function req($data = [], $user = null, $method = 'POST') {
    global $app;
    $request = Request::create('/test', $method, $data);
    $request->setLaravelSession($app->make('session.store'));
    $app->instance('request', $request);
    Auth::guard()->setRequest($request);
    // Set after rebinding: binding a new request resets its user resolver.
    $request->setUserResolver(fn () => $user ?? Auth::user());
    return $request;
}
function rejects(callable $action, $message) {
    try { $action(); } catch (ValidationException $e) { check(true, $message.' ('.collect($e->errors())->flatten()->first().')'); return; }
    throw new RuntimeException('FAIL: expected validation error: '.$message);
}

DB::beginTransaction();
try {
    $tag = 'vendor-test-'.bin2hex(random_bytes(4));
    $password = 'Vendor'.random_int(1000, 9999).'pass';
    $admin = User::forceCreate(['name' => 'Admin fixture', 'email' => $tag.'-admin@example.test', 'password' => bcrypt('x'), 'is_admin' => true, 'is_super_admin' => true]);
    $customer = User::create(['name' => 'Customer fixture', 'email' => $tag.'-customer@example.test', 'password' => bcrypt('x')]);
    $category = App\Models\Category::firstOrFail();
    $vendors = new AdminVendorController;
    $panel = new VendorPanelController;
    $products = new ProductController;
    $library = app(MediaLibrary::class);
    $ledger = new VendorLedger;

    // 1. Registration creates a pending vendor that cannot sign in yet.
    (new VendorAuthController)->register(req(['shop_name' => 'Test Boutique', 'name' => 'Vendor Owner', 'email' => $tag.'@example.test', 'phone' => '01711111111', 'address' => 'Faridpur', 'password' => $password, 'password_confirmation' => $password]));
    $vendor = Vendor::whereHas('user', fn ($q) => $q->where('email', $tag.'@example.test'))->firstOrFail();
    check($vendor->status === 'pending' && $vendor->commission_rate === null, 'Vendor registration creates a pending application without commission');
    rejects(fn () => (new VendorAuthController)->login(req(['email' => $tag.'@example.test', 'password' => $password])), 'Pending vendor cannot sign in');
    check(! Auth::check(), 'Pending vendor is left signed out');

    // 2. Commission is mandatory to approve.
    rejects(fn () => $vendors->updateStatus(req(['status' => 'approved'], $admin, 'PUT'), $vendor), 'Approval without a commission is refused');
    check($vendor->fresh()->status === 'pending', 'Vendor stays pending after refused approval');
    rejects(fn () => $vendors->save(req(['shop_name' => 'X', 'name' => 'Y', 'email' => $tag.'-new@example.test', 'password' => $password, 'password_confirmation' => $password, 'phone' => '01722222222', 'address' => 'Dhaka', 'status' => 'approved'], $admin)), 'Admin create without commission is refused');
    $vendors->updateStatus(req(['status' => 'approved', 'commission_rate' => 10], $admin, 'PUT'), $vendor);
    $vendor->refresh();
    check($vendor->isApproved() && (float) $vendor->commission_rate === 10.0, 'Admin approves the vendor with a 10% commission');

    // 3. Approved vendor signs in; customer sign in refuses a vendor account.
    $response = (new VendorAuthController)->login(req(['email' => $tag.'@example.test', 'password' => $password]));
    check(Auth::id() === $vendor->user_id && $response->getStatusCode() === 302, 'Approved vendor signs in and goes to the seller center');
    Auth::logout();
    rejects(fn () => (new AuthController)->login(req(['email' => $tag.'@example.test', 'password' => $password])), 'Customer sign in refuses a vendor account');
    $vendorUser = $vendor->user;

    // 4. Vendor products are hidden until approved.
    $base = ['name' => 'Vendor Kurti', 'category_id' => $category->id, 'regular_price' => 1200, 'sale_price' => 1000, 'unit' => 'piece', 'stock' => 10, 'description' => '<p>Test</p>'];
    rejects(fn () => $panel->saveProduct(req($base + ['status' => true], $vendorUser), $products, $library), 'Vendor cannot set a product live by themselves');
    $panel->saveProduct(req($base, $vendorUser), $products, $library);
    $product = Product::where('vendor_id', $vendor->id)->latest('id')->firstOrFail();
    check($product->approval_status === 'pending' && ! $product->status, 'Vendor product is saved as pending and hidden');
    $checkout = new CheckoutController;
    $order = ['customer_name' => 'Buyer', 'phone' => '01733333333', 'email' => $customer->email, 'address' => 'Somewhere', 'area' => 'inside_dhaka', 'payment_method' => 'cash_on_delivery', 'policy_accepted' => true];
    rejects(fn () => $checkout->store(req($order + ['items' => [['product_id' => $product->id, 'quantity' => 1]]], $customer)), 'Checkout refuses a product waiting for approval');

    // 5. Admin approves the product; it can be bought; commission is recorded.
    $products->approval(req(['action' => 'approve'], $admin, 'PUT'), $product);
    $product->refresh();
    check($product->status && $product->approval_status === 'approved', 'Admin approval makes the product live');
    $storeProduct = Product::create(['name' => 'Store item', 'category_id' => $category->id, 'regular_price' => 500, 'stock' => 5, 'status' => true]);
    $checkout->store(req($order + ['items' => [['product_id' => $product->id, 'quantity' => 2], ['product_id' => $storeProduct->id, 'quantity' => 1]]], $customer));
    $placed = App\Models\Order::latest('id')->firstOrFail();
    $line = $placed->items()->where('product_id', $product->id)->firstOrFail();
    $storeLine = $placed->items()->where('product_id', $storeProduct->id)->firstOrFail();
    check((int) $line->vendor_id === $vendor->id && (float) $line->total === 2000.0 && (float) $line->commission_amount === 200.0 && (float) $line->vendor_earning === 1800.0, 'Order line records vendor, 10% commission (৳200) and vendor share (৳1800)');
    check($storeLine->vendor_id === null && (float) $storeLine->vendor_earning === 0.0, 'Store-owned product line has no vendor share');

    // 6. Vendor sees the order with only their lines; earnings unlock when completed.
    $orders = $panel->orders(req([], $vendorUser, 'GET'));
    $rows = (new ReflectionProperty($orders, 'props'))->getValue($orders)['records']->items();
    check(count($rows) === 1 && $rows[0]['earning'] === 1800.0 && $rows[0]['total'] === 2000.0, 'Vendor order list shows only their items and earning');
    $summary = $ledger->summary($vendor);
    check($summary['pending_earning'] === 1800.0 && $summary['available'] === 0.0, 'Earning is pending while the order is not completed');
    (new OrderController)->update(req(['status' => 'completed', 'payment_status' => 'paid'], $admin, 'PUT'), $placed);
    $summary = $ledger->summary($vendor);
    check($summary['available'] === 1800.0 && $summary['commission'] === 200.0, 'Completed order makes ৳1800 available and ৳200 admin commission');

    // 7. Withdrawals.
    $withdraw = ['method' => 'bkash', 'account_name' => 'Vendor Owner', 'account_number' => '01711111111'];
    rejects(fn () => $panel->requestWithdrawal(req($withdraw + ['amount' => 5000], $vendorUser), $ledger), 'Withdrawal above the balance is refused');
    rejects(fn () => $panel->requestWithdrawal(req($withdraw + ['amount' => 50], $vendorUser), $ledger), 'Withdrawal below ৳100 is refused');
    $panel->requestWithdrawal(req($withdraw + ['amount' => 1500], $vendorUser), $ledger);
    check($ledger->summary($vendor)['available'] === 300.0, 'Pending request reserves its amount (৳300 left)');
    rejects(fn () => $panel->requestWithdrawal(req($withdraw + ['amount' => 400], $vendorUser), $ledger), 'A second request cannot exceed what is left');
    $request = $vendor->withdrawals()->latest('id')->firstOrFail();
    rejects(fn () => $vendors->processWithdrawal(req(['action' => 'approve'], $admin, 'PUT'), $request), 'Marking paid needs a transaction ID');
    $vendors->processWithdrawal(req(['action' => 'approve', 'transaction_reference' => 'TXN123'], $admin, 'PUT'), $request);
    $summary = $ledger->summary($vendor);
    check($request->fresh()->status === 'approved' && $summary['withdrawn'] === 1500.0 && $summary['available'] === 300.0, 'Paid withdrawal is recorded; vendor sees it as paid');
    rejects(fn () => $vendors->processWithdrawal(req(['action' => 'reject', 'admin_note' => 'x'], $admin, 'PUT'), $request), 'A processed request cannot be processed again');
    $panel->requestWithdrawal(req($withdraw + ['amount' => 200], $vendorUser), $ledger);
    $second = $vendor->withdrawals()->latest('id')->firstOrFail();
    $vendors->processWithdrawal(req(['action' => 'reject', 'admin_note' => 'Wrong number'], $admin, 'PUT'), $second);
    check($second->fresh()->status === 'rejected' && $ledger->summary($vendor)['available'] === 300.0, 'Rejected request returns the amount to the balance');

    // 8. Ownership and re-review.
    $other = Vendor::forceCreate(['user_id' => User::create(['name' => 'Other', 'email' => $tag.'-other@example.test', 'password' => bcrypt('x')])->id, 'shop_name' => 'Other', 'slug' => $tag.'-other', 'phone' => '01700000000', 'status' => 'approved', 'commission_rate' => 5]);
    try { $panel->productForm(req([], $other->user, 'GET'), $products, $product); throw new RuntimeException('FAIL: other vendor opened the product'); }
    catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { check($e->getStatusCode() === 404, "Another vendor cannot open this vendor's product"); }
    $panel->saveProduct(req(['name' => 'Vendor Kurti v2'] + $base, $vendorUser), $products, $library, $product);
    $product->refresh();
    check($product->approval_status === 'pending' && ! $product->status, 'Vendor edit sends the product back to review and hides it');
    $products->approval(req(['action' => 'reject', 'note' => 'Add better photos'], $admin, 'PUT'), $product);
    check($product->fresh()->approval_status === 'rejected' && $product->fresh()->approval_note === 'Add better photos', 'Admin can reject with a note for the vendor');
    $products->approval(req(['action' => 'approve'], $admin, 'PUT'), $product);

    // 9. Suspension hides products and blocks the panel.
    $vendors->updateStatus(req(['status' => 'suspended'], $admin, 'PUT'), $vendor);
    check(! $product->fresh()->status, 'Suspending a vendor hides all their products');
    Auth::login($vendorUser->fresh());
    $middlewareResponse = (new App\Http\Middleware\VendorOnly)->handle(req([], null, 'GET'), fn () => response('ok'));
    check(! Auth::check() && $middlewareResponse->getStatusCode() !== 200, 'Suspended vendor is signed out of the seller center');
    $vendors->updateStatus(req(['status' => 'approved', 'commission_rate' => 12], $admin, 'PUT'), $vendor);
    check($product->fresh()->status && (float) $vendor->fresh()->commission_rate === 12.0, 'Re-approving restores approved products with the new commission');
    check((float) $line->fresh()->commission_rate === 10.0, 'Old orders keep the commission rate from order time');

    echo "\nAll vendor marketplace checks passed.\n";
} finally {
    DB::rollBack();
}

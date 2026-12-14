<?php

use App\Http\Controllers\StoreContentController;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\PurchaseMatching;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

DB::beginTransaction();
try {
    $admin = User::forceCreate([
        'name' => 'Tracking fixture', 'email' => 'tracking-'.bin2hex(random_bytes(5)).'@example.test',
        'password' => bin2hex(random_bytes(16)), 'is_admin' => true, 'is_super_admin' => true,
    ]);
    $request = function (?string $id) use ($app, $admin) {
        $request = Request::create('/admin/settings', 'POST', ['company_name' => 'Tracking fixture', 'gtm_container_id' => $id]);
        $app->instance('request', $request);
        $request->setLaravelSession($app->make('session.store'));
        $request->setUserResolver(fn () => $admin);

        return $request;
    };
    $controller = new StoreContentController;
    $media = $app->make(MediaLibrary::class);
    $controller->saveSettings($request('GTM-TEST123'), $media);
    if (SiteSetting::current()['gtm_container_id'] !== 'GTM-TEST123') {
        throw new RuntimeException('Web GTM ID was not saved');
    }
    try {
        $controller->saveSettings($request('https://invalid.example'), $media);
        throw new RuntimeException('Invalid Web GTM ID accepted');
    } catch (ValidationException $exception) {
        if (! isset($exception->errors()['gtm_container_id'])) {
            throw $exception;
        }
    }
    $controller->saveSettings($request(null), $media);
    if (SiteSetting::current()['gtm_container_id'] !== null) {
        throw new RuntimeException('Web GTM ID was not cleared');
    }
    echo "PASS: Admin can save, validate and clear the sole tracking ID\n";

    $renderStorefront = fn (?string $id) => view('storefront', [
        'page' => ['component' => 'Storefront/Home', 'url' => '/', 'version' => null,
            'props' => ['storeSettings' => ['gtm_container_id' => $id]]],
    ])->render();
    $html = $renderStorefront('GTM-TEST123');
    $snippet = strpos($html, "googletagmanager.com/gtm.js?id=");
    if ($snippet === false || $snippet > strpos($html, 'type="module"')
        || ! str_contains($html, "'dataLayer',\"GTM-TEST123\"")
        || ! str_contains($html, '/ns.html?id=GTM-TEST123')) {
        throw new RuntimeException('Web GTM snippet missing or loaded after the storefront bundle');
    }
    if (str_contains($renderStorefront(null), 'googletagmanager.com/gtm.js')
        || str_contains($renderStorefront('invalid'), 'googletagmanager.com/gtm.js')) {
        throw new RuntimeException('Blank or invalid ID rendered a GTM snippet');
    }
    echo "PASS: Web GTM bootstraps in the storefront head using only a valid ID\n";

    $matching = PurchaseMatching::forOrder(new Order([
        'customer_name' => 'Test Person', 'phone' => '01700000000', 'address' => 'Dhaka 1207',
    ]));
    if ($matching !== [
        'phone_number' => hash('sha256', '8801700000000'),
        'address' => [
            'sha256_first_name' => hash('sha256', 'test'),
            'sha256_last_name' => hash('sha256', 'person'),
            'city' => hash('sha256', 'dhaka'),
            'postal_code' => hash('sha256', '1207'),
            'country' => hash('sha256', 'bd'),
        ],
    ]) {
        throw new RuntimeException('Purchase matching data differs from expected normalized hashes');
    }
    echo "PASS: Purchase matching uses hashed fields and omits missing email\n";
} finally {
    DB::rollBack();
}

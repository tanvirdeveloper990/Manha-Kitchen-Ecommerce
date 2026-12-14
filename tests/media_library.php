<?php
// Checks the media usage tabs and bulk delete. Test files and rows are removed at the end.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\MediaController;
use App\Models\Banner;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\MediaLibrary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function check($ok, $message) { if (! $ok) throw new RuntimeException('FAIL: '.$message); echo "PASS: $message\n"; }
function req($data, $user, $method = 'GET') {
    global $app;
    $request = Request::create('/admin/media', $method, $data);
    $request->setLaravelSession($app->make('session.store'));
    $app->instance('request', $request);
    $request->setUserResolver(fn () => $user);
    return $request;
}
function props($response) { return (new ReflectionProperty($response, 'props'))->getValue($response); }

$tag = 'media-test-'.bin2hex(random_bytes(4));
$disk = Storage::disk('public');
$paths = ["media/images/$tag-used.webp", "media/images/$tag-unused-1.webp", "media/images/$tag-unused-2.webp"];
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
DB::beginTransaction();
try {
    $admin = User::forceCreate(['name' => 'Media fixture', 'email' => $tag.'@example.test', 'password' => bcrypt('x'), 'is_admin' => true, 'is_super_admin' => true]);
    $library = app(MediaLibrary::class);
    foreach ($paths as $path) { $disk->put($path, $png); $library->register($path, basename($path), $admin->id); }
    $banner = Banner::create(['image' => '/storage/'.$paths[0], 'serial' => 999]);
    $ids = MediaAsset::whereIn('path', $paths)->orderBy('path')->pluck('id', 'path');
    $controller = new MediaController;

    $all = props($controller->index(req(['search' => $tag], $admin), $library));
    check($all['counts'] === ['all' => 3, 'in_use' => 1, 'unused' => 2], 'Counts: 3 files, 1 in use, 2 unused');
    $inUse = props($controller->index(req(['search' => $tag, 'usage' => 'in_use'], $admin), $library));
    check(count($inUse['assets']->items()) === 1 && $inUse['assets']->items()[0]['in_use'], 'In use tab shows only the banner image');
    $unused = props($controller->index(req(['search' => $tag, 'usage' => 'unused'], $admin), $library));
    check(count($unused['assets']->items()) === 2 && ! $unused['assets']->items()[0]['in_use'], 'Unused tab shows the two unused images');

    $controller->bulkDestroy(req(['ids' => $ids->values()->all()], $admin, 'POST'), $library);
    check(! MediaAsset::where('path', $paths[1])->exists() && ! MediaAsset::where('path', $paths[2])->exists(), 'Bulk delete removes both unused files');
    check(! $disk->exists($paths[1]) && ! $disk->exists($paths[2]), 'Their files are gone from storage');
    check(MediaAsset::where('path', $paths[0])->exists() && $disk->exists($paths[0]), 'The in-use banner image is kept even though it was selected');
    check(session('success') === '2 files deleted. 1 in-use file was kept.', 'Message says 2 deleted, 1 kept');

    $banner->delete();
    echo "\nAll media library checks passed.\n";
} finally {
    DB::rollBack();
    foreach ($paths as $path) $disk->delete($path);
}

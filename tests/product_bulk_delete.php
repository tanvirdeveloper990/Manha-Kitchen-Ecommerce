<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
Illuminate\Support\Facades\DB::purge('sqlite');
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
Schema::create('products', function ($t) { $t->id(); $t->string('name'); $t->string('featured_image_one')->nullable(); $t->string('featured_image_two')->nullable(); $t->timestamps(); });
foreach (['product_images'=>'path','product_variants'=>'image_path'] as $table=>$column) Schema::create($table,function($t)use($column){$t->id();$t->foreignId('product_id')->constrained()->cascadeOnDelete();$t->string($column)->nullable();});
DB::table('products')->insert([['id'=>1,'name'=>'One','featured_image_one'=>'shared.webp'],['id'=>2,'name'=>'Two','featured_image_one'=>'shared.webp'],['id'=>3,'name'=>'Keep','featured_image_one'=>null]]);
DB::table('product_images')->insert(['product_id'=>1,'path'=>'gallery.webp']);
DB::table('product_variants')->insert(['product_id'=>2,'image_path'=>'variant.webp']);
$library = new class extends App\Services\MediaLibrary { public array $cleaned=[]; public function deleteIfUnused(string $url): bool { $this->cleaned[]=$url; return true; } };
$admin=(new App\Models\User)->forceFill(['is_admin'=>true,'is_super_admin'=>true]);
function req($ids,$admin) {global $app;$r=Illuminate\Http\Request::create('/admin/products/bulk-delete','POST',['ids'=>$ids]);$app->instance('request',$r);$r->setUserResolver(fn()=>$admin);return $r;}
function check($ok,$message){if(!$ok)throw new RuntimeException($message);echo "PASS: $message\n";}
$c=new App\Http\Controllers\ProductController;
try{$c->bulkDestroy(req([1,999],$admin),$library);throw new RuntimeException('Invalid batch accepted');}catch(Illuminate\Validation\ValidationException $e){check(DB::table('products')->count()===3,'Invalid batch deletes nothing');}
try{$c->bulkDestroy(req([1],(new App\Models\User)->forceFill(['is_admin'=>false])),$library);throw new RuntimeException('Unauthorized');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){check($e->getStatusCode()===403,'Bulk deletion requires product permission');}
$c->bulkDestroy(req([1,2],$admin),$library);
check(DB::table('products')->pluck('id')->all()===[3],'Only selected products deleted');
check(DB::table('product_images')->count()===0 && DB::table('product_variants')->count()===0,'Related images and variants removed');
sort($library->cleaned);check($library->cleaned===['gallery.webp','shared.webp','variant.webp'],'Unique image paths passed to unused-media cleanup');


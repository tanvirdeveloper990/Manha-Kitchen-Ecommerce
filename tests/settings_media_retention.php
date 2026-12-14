<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);Illuminate\Support\Facades\DB::purge('sqlite');
Illuminate\Support\Facades\Schema::create('site_settings',function($t){$t->id();$t->text('data');$t->timestamps();});
App\Models\SiteSetting::create(['id'=>1,'data'=>['company_name'=>'Test','header_logo'=>'/storage/old.png']]);
$library=new class extends App\Services\MediaLibrary {public array $deleted=[];public function selectedImage(string $url):string{return $url;}public function deleteIfUnused(string $url):bool{$this->deleted[]=$url;return true;}};
$r=Illuminate\Http\Request::create('/admin/settings','POST',['company_name'=>'Test','header_logo_path'=>'/storage/new.png']);$app->instance('request',$r);$r->setUserResolver(fn()=>(new App\Models\User)->forceFill(['is_admin'=>true,'is_super_admin'=>true]));
(new App\Http\Controllers\StoreContentController)->saveSettings($r,$library);
if(App\Models\SiteSetting::current()['header_logo']!=='/storage/new.png'||count($library->deleted))throw new RuntimeException('Logo replacement removed previous media');
echo "PASS: Logo updated without deleting previous media\n";

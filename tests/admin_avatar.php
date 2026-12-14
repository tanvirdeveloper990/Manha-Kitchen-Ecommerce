<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
Illuminate\Support\Facades\DB::purge('sqlite');
Illuminate\Support\Facades\Schema::create('users',function($t){$t->id();$t->string('name');$t->boolean('is_admin')->default(false);$t->string('avatar')->nullable();$t->timestamps();});
Illuminate\Support\Facades\Storage::fake('public');
$admin=App\Models\User::forceCreate(['name'=>'Admin','is_admin'=>true]);
function check($ok,$message){if(!$ok)throw new RuntimeException($message);echo "PASS: $message\n";}
function req($user,$file=null){global $app;$r=Illuminate\Http\Request::create('/admin/profile/avatar','POST',[],[], $file?['avatar'=>$file]:[]);$app->instance('request',$r);$r->setUserResolver(fn()=>$user);return $r;}
$c=new App\Http\Controllers\AuthController;
$tmp=tempnam(sys_get_temp_dir(),'avatar-test');
try {
    file_put_contents($tmp,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    $upload=fn()=>new Illuminate\Http\UploadedFile($tmp,'avatar.png','image/png',null,true);
    $c->avatar(req($admin,$upload()));
    $first=$admin->fresh()->avatar;
    check(str_starts_with($first,'/storage/avatars/') && Illuminate\Support\Facades\Storage::disk('public')->exists(substr($first,9)), 'Profile picture is stored and saved to user');
    $c->avatar(req($admin,$upload()));
    check($admin->fresh()->avatar!==$first && !Illuminate\Support\Facades\Storage::disk('public')->exists(substr($first,9)), 'Replacing picture removes previous local upload');
    try{$c->avatar(req($admin));throw new RuntimeException('Missing file accepted');}catch(Illuminate\Validation\ValidationException $e){check(isset($e->errors()['avatar']),'Missing image is rejected');}
    try{$c->avatar(req((new App\Models\User)->forceFill(['is_admin'=>false]),$upload()));throw new RuntimeException('Unauthorized');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){check($e->getStatusCode()===403,'Upload requires administrator account');}
} finally {unlink($tmp); foreach(Illuminate\Support\Facades\Storage::disk('public')->files('avatars') as $path) Illuminate\Support\Facades\Storage::disk('public')->delete($path);}

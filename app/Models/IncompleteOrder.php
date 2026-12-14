<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class IncompleteOrder extends Model {
    protected $guarded = [];
    protected function casts(): array { return ['items'=>'array','subtotal'=>'decimal:2']; }
    public static function sessionKey($request): string {
        if (!$request->session()->has('incomplete_order_key')) {
            $request->session()->put('incomplete_order_key', (string) \Illuminate\Support\Str::uuid());
        }
        return hash('sha256',$request->session()->get('incomplete_order_key'));
    }
}

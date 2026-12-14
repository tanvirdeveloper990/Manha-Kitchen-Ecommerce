<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AdminCustomerController extends Controller
{
    private function checkoutCustomers()
    {
        return Order::where(function ($query) {
            $query->whereNull('customer_id')->orWhereHas('customer', function ($user) {
                $user->where('is_admin', true)->orWhere('is_super_admin', true);
            });
        });
    }

    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('users.manage'), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAccess($request);
        $search = $request->validate(['search' => 'nullable|string|max:150'])['search'] ?? '';
        // Anonymous counter (POS) sales are not customers.
        $buyers = DB::table('orders')->whereNull('customer_deleted_at')->where(fn ($q) => $q->where('source', '!=', 'pos')->orWhere('phone', '!=', ''))->selectRaw("id, 'order' as kind, customer_name as name, email, phone, address, created_at, 1 as orders_count, created_at as last_order_at, ip_address");
        $accounts = DB::table('users')->where('is_admin', false)->where('is_super_admin', false)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('orders')->whereColumn('orders.customer_id', 'users.id'))
            ->selectRaw("id, 'account' as kind, name, email, phone, address, created_at, 0 as orders_count, NULL as last_order_at, last_ip_address as ip_address");
        $query = DB::query()->fromSub($buyers->unionAll($accounts), 'customers')
            ->select('customers.*')->selectRaw('EXISTS (SELECT 1 FROM blocked_ips WHERE blocked_ips.ip_address = customers.ip_address) as ip_blocked');
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%'));
        }

        return Inertia::render('Customers', [
            'records' => $query->orderByDesc('last_order_at')->orderByDesc('created_at')->orderBy('kind')->orderByDesc('id')->paginate(50)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function destroy(Request $request, string $kind, int $id)
    {
        $this->authorizeAccess($request);
        DB::transaction(fn () => $this->deleteCustomer($kind, $id));
        return back()->with('success', 'Customer deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate([
            'customers' => 'required|array|min:1|max:50',
            'customers.*.kind' => 'required|in:account,order',
            'customers.*.id' => 'required|integer|min:1',
        ]);
        DB::transaction(function () use ($data) {
            foreach (collect($data['customers'])->unique(fn ($row) => $row['kind'].'-'.$row['id']) as $row) {
                $this->deleteCustomer($row['kind'], $row['id']);
            }
        });
        return back()->with('success', 'Selected customers deleted.');
    }

    private function deleteCustomer(string $kind, int $id): void
    {
        if ($kind === 'order') {
            Order::whereNull('customer_deleted_at')->findOrFail($id)->forceFill(['customer_deleted_at' => now()])->save();
        } elseif ($kind === 'account') {
            $account = User::where('is_admin', false)->where('is_super_admin', false)->lockForUpdate()->findOrFail($id);
            abort_if(Order::where('customer_id', $id)->exists(), 422, 'Delete the customer checkout rows instead.');
            $account->delete();
        } else {
            abort(404);
        }
    }

    public function setIpBlock(Request $request, string $kind, int $id)
    {
        $this->authorizeAccess($request);
        $data = $request->validate(['blocked' => 'required|boolean']);
        if ($kind === 'order') {
            $ip = Order::findOrFail($id)->ip_address;
        } elseif ($kind === 'account') {
            $ip = User::where('is_admin', false)->where('is_super_admin', false)->findOrFail($id)->last_ip_address;
        } else {
            abort(404);
        }
        if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['ip_address' => 'No IP address was recorded for this customer.']);
        }
        if ($data['blocked']) {
            \App\Models\BlockedIp::firstOrCreate(['ip_address' => $ip], ['blocked_by' => $request->user()->id]);
        } else {
            \App\Models\BlockedIp::where('ip_address', $ip)->delete();
        }
        return back()->with('success', $data['blocked'] ? 'Customer IP blocked. Orders from this IP are disabled.' : 'Customer IP unblocked. Orders from this IP are allowed.');
    }

    public function show(Request $request, string $kind, int $id)
    {
        $this->authorizeAccess($request);
        if ($kind === 'order') {
            $account = null;
            $query = Order::whereKey($id);
            $query->firstOrFail();
        } elseif ($kind === 'account') {
            $account = User::where('is_admin', false)->where('is_super_admin', false)->findOrFail($id);
            $query = Order::where('customer_id', $account->id);
        } elseif ($kind === 'guest') {
            $guest = $this->checkoutCustomers()->findOrFail($id);
            $account = null;
            $query = $this->checkoutCustomers()->whereKey($guest->id);
        } else {
            abort(404);
        }
        $latest = (clone $query)->latest('id')->first();
        if ($latest) $query->whereKey($latest->id);

        return Inertia::render('CustomerDetails', [
            'customer' => [
                'name' => $latest?->customer_name ?? $account?->name,
                'phone' => $latest?->phone ?? $account?->phone,
                'email' => $latest?->email ?? $account?->email,
                'address' => $latest?->address ?? $account?->address,
                'kind' => $kind,
                'order_id' => $latest?->id,
                'account' => $account?->only(['name', 'email', 'phone', 'address', 'created_at']),
                'orders_count' => (clone $query)->count(),
                'total_order_value' => (clone $query)->sum('total'),
            ],
            'orders' => $query->with('items')->latest('id')->paginate(50)->withQueryString(),
        ]);
    }
}

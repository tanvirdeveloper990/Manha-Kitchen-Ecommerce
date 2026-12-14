<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorWithdrawal;
use App\Services\VendorLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AdminVendorController extends Controller
{
    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()->hasPermission('vendors.manage'), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAccess($request);
        $filters = $request->validate([
            'search' => 'nullable|string|max:200',
            'status' => ['nullable', Rule::in(Vendor::STATUSES)],
        ]);

        return Inertia::render('AdminVendors', [
            'records' => Vendor::with('user:id,name,email')
                ->withCount(['products', 'products as pending_products_count' => fn ($query) => $query->where('approval_status', 'pending')])
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search) {
                    $query->where('shop_name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($user) => $user->where('email', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%'));
                }))
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Vendor $vendor) => [
                    'id' => $vendor->id,
                    'shop_name' => $vendor->shop_name,
                    'owner' => $vendor->user?->name,
                    'email' => $vendor->user?->email,
                    'phone' => $vendor->phone,
                    'status' => $vendor->status,
                    'commission_rate' => $vendor->commission_rate !== null ? (float) $vendor->commission_rate : null,
                    'products' => $vendor->products_count,
                    'pending_products' => $vendor->pending_products_count,
                    'created_at' => $vendor->created_at?->toIso8601String(),
                ]),
            'counts' => Vendor::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'filters' => $filters,
        ]);
    }

    public function form(Request $request, VendorLedger $ledger, ?Vendor $vendor = null)
    {
        $this->authorizeAccess($request);
        $vendor?->load('user:id,name,email');

        return Inertia::render('AdminVendorForm', [
            'vendor' => $vendor ? $vendor->only(['id', 'shop_name', 'slug', 'phone', 'address', 'description', 'payout_method', 'payout_account_name', 'payout_account_number', 'payout_details', 'status', 'admin_note']) + [
                'commission_rate' => $vendor->commission_rate !== null ? (float) $vendor->commission_rate : null,
                'name' => $vendor->user?->name,
                'email' => $vendor->user?->email,
                'approved_at' => $vendor->approved_at?->toIso8601String(),
                'created_at' => $vendor->created_at?->toIso8601String(),
            ] : null,
            'summary' => $vendor ? $ledger->summary($vendor) : null,
            'productCounts' => $vendor ? Product::where('vendor_id', $vendor->id)->selectRaw('approval_status, COUNT(*) as total')->groupBy('approval_status')->pluck('total', 'approval_status') : null,
            'statuses' => Vendor::STATUSES,
            'methods' => Vendor::PAYOUT_METHODS,
        ]);
    }

    public function save(Request $request, ?Vendor $vendor = null)
    {
        $this->authorizeAccess($request);
        $userId = $vendor?->user_id;
        $data = $request->validate([
            'shop_name' => 'required|string|max:120',
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($userId)],
            'password' => [$vendor ? 'nullable' : 'required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]{8,30}$/'],
            'address' => 'required|string|max:500',
            'description' => 'nullable|string|max:2000',
            'payout_method' => ['nullable', Rule::in(Vendor::PAYOUT_METHODS)],
            'payout_account_name' => 'nullable|string|max:120',
            'payout_account_number' => 'nullable|string|max:60',
            'payout_details' => 'nullable|string|max:500',
            'commission_rate' => 'required|numeric|min:0|max:100',
            'status' => ['required', Rule::in(Vendor::STATUSES)],
            'admin_note' => 'nullable|string|max:1000',
        ], [
            'commission_rate.required' => 'Set a commission percentage for this vendor.',
            'phone.regex' => 'Enter a valid phone number.',
        ]);
        if ($userId === null && User::where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => 'This email is already used by another account.']);
        }
        if ($vendor && User::whereKey($userId)->value('is_admin')) {
            throw ValidationException::withMessages(['email' => 'An admin account cannot be a vendor.']);
        }

        $vendor = DB::transaction(function () use ($data, $vendor) {
            $user = $vendor?->user ?? new User;
            $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'address' => $data['address']]);
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }
            $user->save();

            $vendor ??= new Vendor(['user_id' => $user->id]);
            $vendor->user_id = $user->id;
            $vendor->fill(collect($data)->only(['shop_name', 'phone', 'address', 'description', 'payout_method', 'payout_account_name', 'payout_account_number', 'payout_details'])->all());
            if (! $vendor->exists || $vendor->isDirty('shop_name')) {
                $vendor->slug = Vendor::uniqueSlug($data['shop_name'], $vendor->id);
            }
            $vendor->commission_rate = $data['commission_rate'];
            $vendor->admin_note = $data['admin_note'] ?? null;
            $this->applyStatus($vendor, $data['status']);

            return $vendor;
        });

        return redirect('/admin/vendors/'.$vendor->id.'/edit')->with('success', 'Vendor saved.');
    }

    public function updateStatus(Request $request, Vendor $vendor)
    {
        $this->authorizeAccess($request);
        $data = $request->validate([
            'status' => ['required', Rule::in(Vendor::STATUSES)],
            'commission_rate' => 'nullable|required_if:status,approved|numeric|min:0|max:100',
            'admin_note' => 'nullable|required_if:status,rejected|string|max:1000',
        ], [
            'commission_rate.required_if' => 'Set a commission percentage before approving this vendor.',
            'admin_note.required_if' => 'Tell the vendor why the application was rejected.',
        ]);

        DB::transaction(function () use ($vendor, $data) {
            if (isset($data['commission_rate'])) {
                $vendor->commission_rate = $data['commission_rate'];
            }
            if (array_key_exists('admin_note', $data)) {
                $vendor->admin_note = $data['admin_note'];
            }
            $this->applyStatus($vendor, $data['status']);
        });

        return back()->with('success', 'Vendor '.($data['status'] === 'approved' ? 'approved and activated.' : 'marked as '.$data['status'].'.'));
    }

    public function withdrawals(Request $request)
    {
        $this->authorizeAccess($request);
        $filters = $request->validate(['status' => 'nullable|in:pending,approved,rejected']);

        return Inertia::render('AdminVendorWithdrawals', [
            'records' => VendorWithdrawal::with(['vendor:id,shop_name', 'processor:id,name'])
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (VendorWithdrawal $withdrawal) => [
                    'id' => $withdrawal->id,
                    'vendor_id' => $withdrawal->vendor_id,
                    'shop_name' => $withdrawal->vendor?->shop_name,
                    'amount' => (float) $withdrawal->amount,
                    'method' => $withdrawal->method,
                    'account_name' => $withdrawal->account_name,
                    'account_number' => $withdrawal->account_number,
                    'vendor_note' => $withdrawal->vendor_note,
                    'status' => $withdrawal->status,
                    'admin_note' => $withdrawal->admin_note,
                    'transaction_reference' => $withdrawal->transaction_reference,
                    'processed_by' => $withdrawal->processor?->name,
                    'created_at' => $withdrawal->created_at?->toIso8601String(),
                    'processed_at' => $withdrawal->processed_at?->toIso8601String(),
                ]),
            'counts' => VendorWithdrawal::selectRaw('status, COUNT(*) as total, SUM(amount) as amount')->groupBy('status')->get()->keyBy('status'),
            'filters' => $filters,
        ]);
    }

    public function processWithdrawal(Request $request, VendorWithdrawal $withdrawal)
    {
        $this->authorizeAccess($request);
        $data = $request->validate([
            'action' => 'required|in:approve,reject',
            'transaction_reference' => 'nullable|required_if:action,approve|string|max:120',
            'admin_note' => 'nullable|required_if:action,reject|string|max:500',
        ], [
            'transaction_reference.required_if' => 'Enter the transaction ID of the payment you sent.',
            'admin_note.required_if' => 'Tell the vendor why this request was rejected.',
        ]);

        DB::transaction(function () use ($request, $withdrawal, $data) {
            $withdrawal = VendorWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->first();
            if ($withdrawal->status !== 'pending') {
                throw ValidationException::withMessages(['action' => 'This request has already been processed.']);
            }
            $withdrawal->forceFill([
                'status' => $data['action'] === 'approve' ? 'approved' : 'rejected',
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'admin_note' => $data['admin_note'] ?? null,
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ])->save();
        });

        return back()->with('success', $data['action'] === 'approve' ? 'Withdrawal marked as paid.' : 'Withdrawal rejected. The amount is back in the vendor balance.');
    }

    /** A vendor can only be active with a commission; inactive vendors' products leave the website. */
    private function applyStatus(Vendor $vendor, string $status): void
    {
        if ($status === 'approved' && $vendor->commission_rate === null) {
            throw ValidationException::withMessages(['commission_rate' => 'Set a commission percentage before approving this vendor.']);
        }
        $wasApproved = $vendor->exists && $vendor->getOriginal('status') === 'approved';
        $vendor->status = $status;
        if ($status === 'approved' && ! $vendor->approved_at) {
            $vendor->approved_at = now();
        }
        $vendor->save();

        if ($status === 'approved' && ! $wasApproved) {
            Product::where('vendor_id', $vendor->id)->where('approval_status', 'approved')->update(['status' => true]);
        } elseif ($status !== 'approved') {
            Product::where('vendor_id', $vendor->id)->update(['status' => false]);
        }
    }
}

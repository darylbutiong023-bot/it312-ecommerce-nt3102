<?php

namespace App\Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Users\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = Address::where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        return view('users::addresses.index', compact('addresses'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $userId = $request->user()->id;

        // The user's first address automatically becomes the default.
        $makeDefault = ! Address::where('user_id', $userId)->exists() || $request->boolean('is_default');

        DB::transaction(function () use ($data, $userId, $makeDefault) {
            if ($makeDefault) {
                Address::where('user_id', $userId)->update(['is_default' => false]);
            }
            Address::create($data + ['user_id' => $userId, 'is_default' => $makeDefault]);
        });

        return redirect()->route('account.addresses.index')->with('success', 'Address added.');
    }

    public function edit(Request $request, Address $address)
    {
        $this->ensureOwner($request, $address);

        return view('users::addresses.edit', compact('address'));
    }

    public function update(Request $request, Address $address)
    {
        $this->ensureOwner($request, $address);
        $address->update($this->validated($request));

        if ($request->boolean('is_default')) {
            $this->makeDefault($address);
        }

        return redirect()->route('account.addresses.index')->with('success', 'Address updated.');
    }

    public function destroy(Request $request, Address $address)
    {
        $this->ensureOwner($request, $address);
        $wasDefault = $address->is_default;
        $address->delete();

        // If the default address was deleted, promote the newest remaining one.
        if ($wasDefault) {
            $next = Address::where('user_id', $request->user()->id)->orderByDesc('id')->first();
            if ($next) {
                $this->makeDefault($next);
            }
        }

        return redirect()->route('account.addresses.index')->with('success', 'Address deleted.');
    }

    public function setDefault(Request $request, Address $address)
    {
        $this->ensureOwner($request, $address);
        $this->makeDefault($address);

        return redirect()->route('account.addresses.index')->with('success', 'Default address updated.');
    }

    private function makeDefault(Address $address): void
    {
        DB::transaction(function () use ($address) {
            Address::where('user_id', $address->user_id)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
    }

    // Users may only touch their own addresses.
    private function ensureOwner(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 403);
    }

    // Rules match the addresses migration (phone max 20, postal_code max 10, barangay/region/postal_code nullable).
    private function validated(Request $request): array
    {
        return $request->validate([
            'recipient' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
        ]);
    }
}

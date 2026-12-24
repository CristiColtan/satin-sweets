<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $customer = $request->user()->customer;

        if (!$customer) {
            return response()->json([]);
        }

        return response()->json(
            $customer->addresses()->shipping()->orderByDesc('is_default')->orderByDesc('id')->get()
        );
    }

    public function store(AddressRequest $request)
    {
        $customer = $request->user()->customer;

        if (!$customer) {
            abort(422, 'Completează-ți mai întâi numărul de telefon din „Informații”.');
        }

        return response()->json($customer->saveShippingAddress($request->validated()), 201);
    }

    public function update(AddressRequest $request, CustomerAddress $address)
    {
        $customer = $this->ownerOrFail($request, $address);

        return response()->json($customer->saveShippingAddress($request->validated(), $address));
    }

    public function destroy(Request $request, CustomerAddress $address)
    {
        $this->ownerOrFail($request, $address)->deleteShippingAddress($address);

        return response()->noContent();
    }

    private function ownerOrFail(Request $request, CustomerAddress $address): Customer
    {
        $customer = $request->user()->customer;

        if (!$customer || (int)$address->customer_id !== (int)$customer->user_id) {
            abort(404);
        }

        return $customer;
    }
}

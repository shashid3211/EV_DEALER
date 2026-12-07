<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Models\Customer;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Customer::class);

        $customers = Customer::query()
            ->when($request->string('search')->trim()->isNotEmpty(), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(function ($q) use ($term) {
                    $q->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('business_name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('customer_code', 'like', $term);
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(StoreCustomerRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $customer = Customer::create([
            ...$data,
            'customer_code' => 'CUS-'.strtoupper(bin2hex(random_bytes(4))),
            'is_active' => true,
        ]);

        $audit->record('customer.created', $customer, [], $customer->only([
            'customer_code', 'customer_type', 'first_name', 'last_name',
            'business_name', 'phone', 'email',
        ]));

        return to_route('customers.index')->with('success', 'Customer created.');
    }
}

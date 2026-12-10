<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListCustomersRequest;
use App\Http\Resources\Api\CustomerResource;
use App\Models\Customer;
use App\Services\Api\ApiOperation;
use App\Services\Api\ApiScope;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Müşteriler (salt okunur). */
class CustomerController extends Controller
{
    #[ApiOperation(summary: 'List customers.', tag: 'customers', scope: ApiScope::CustomersRead, response: CustomerResource::class, list: true, request: ListCustomersRequest::class)]
    public function index(ListCustomersRequest $request): AnonymousResourceCollection
    {
        $query = Customer::query()
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->validated('type'), fn ($query, string $type) => $query->where('type', $type))
            ->when($request->updatedSince(), fn ($query, CarbonImmutable $since) => $query->where('updated_at', '>=', $since))
            ->orderBy('id');

        return CustomerResource::collection($query->cursorPaginate($request->perPage())->withQueryString());
    }

    #[ApiOperation(summary: 'Show a customer.', tag: 'customers', scope: ApiScope::CustomersRead, response: CustomerResource::class)]
    public function show(string $publicId): CustomerResource
    {
        return new CustomerResource(Customer::query()->where('public_id', $publicId)->firstOrFail());
    }
}

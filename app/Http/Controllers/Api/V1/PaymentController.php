<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListPaymentsRequest;
use App\Http\Resources\Api\PaymentResource;
use App\Models\Billing\Payment;
use App\Models\Customer;
use App\Services\Api\ApiOperation;
use App\Services\Api\ApiScope;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Ödemeler (salt okunur). */
class PaymentController extends Controller
{
    #[ApiOperation(summary: 'List payments.', tag: 'payments', scope: ApiScope::PaymentsRead, response: PaymentResource::class, list: true, request: ListPaymentsRequest::class)]
    public function index(ListPaymentsRequest $request): AnonymousResourceCollection
    {
        $query = Payment::query()
            ->with(['customer:id,public_id', 'order:id,public_id', 'invoice:id,public_id'])
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->validated('currency'), fn ($query, string $currency) => $query->where('currency', $currency))
            ->when($request->validated('customer'), fn ($query, string $customer) => $query->whereIn('customer_id', Customer::query()->where('public_id', $customer)->select('id')))
            ->when($request->updatedSince(), fn ($query, CarbonImmutable $since) => $query->where('updated_at', '>=', $since))
            ->orderBy('id');

        return PaymentResource::collection($query->cursorPaginate($request->perPage())->withQueryString());
    }

    #[ApiOperation(summary: 'Show a payment.', tag: 'payments', scope: ApiScope::PaymentsRead, response: PaymentResource::class)]
    public function show(string $publicId): PaymentResource
    {
        return new PaymentResource(Payment::query()
            ->with(['customer:id,public_id', 'order:id,public_id', 'invoice:id,public_id'])
            ->where('public_id', $publicId)
            ->firstOrFail());
    }
}

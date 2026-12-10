<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListLicensesRequest;
use App\Http\Resources\Api\LicenseResource;
use App\Models\Customer;
use App\Models\License;
use App\Services\Api\ApiOperation;
use App\Services\Api\ApiScope;
use Carbon\CarbonImmutable;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Lisanslar (salt okunur). Lisans anahtarı hiçbir yanıtta yer almaz. */
class LicenseController extends Controller
{
    #[ApiOperation(summary: 'List licenses (the license key is never returned).', tag: 'licenses', scope: ApiScope::LicensesRead, response: LicenseResource::class, list: true, request: ListLicensesRequest::class)]
    public function index(ListLicensesRequest $request): AnonymousResourceCollection
    {
        $query = License::query()
            ->with(['customer:id,public_id', 'plan:id,code'])
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->validated('customer'), fn ($query, string $customer) => $query->whereIn('customer_id', Customer::query()->where('public_id', $customer)->select('id')))
            ->when($request->updatedSince(), fn ($query, CarbonImmutable $since) => $query->where('updated_at', '>=', $since))
            ->orderBy('id');

        return LicenseResource::collection($query->cursorPaginate($request->perPage())->withQueryString());
    }

    #[ApiOperation(summary: 'Show a license (the license key is never returned).', tag: 'licenses', scope: ApiScope::LicensesRead, response: LicenseResource::class)]
    public function show(string $publicId): LicenseResource
    {
        return new LicenseResource(License::query()->with(['customer:id,public_id', 'plan:id,code'])->where('public_id', $publicId)->firstOrFail());
    }
}

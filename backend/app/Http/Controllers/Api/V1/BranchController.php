<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\NearestBranchesRequest;
use App\Http\Resources\BranchResource;
use App\Models\Bank;
use App\Services\BranchService;

class BranchController extends Controller
{
    public function __construct(private readonly BranchService $branchService)
    {
    }

    public function nearest(NearestBranchesRequest $request)
    {
        $validated = $request->validated();

        $bankId = null;
        if (!empty($validated['bank'])) {
            $bankId = Bank::where('slug', $validated['bank'])->value('id');
        }

        $branches = $this->branchService->findNearest(
            lat: (float) $validated['lat'],
            lng: (float) $validated['lng'],
            radiusKm: (float) ($validated['radius'] ?? 5),
            bankId: $bankId,
        );

        return BranchResource::collection($branches);
    }
}

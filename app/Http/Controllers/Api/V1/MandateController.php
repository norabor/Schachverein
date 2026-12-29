<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\SepaMandate;
use App\Services\MandateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MandateController extends Controller
{
    public function __construct(private MandateService $mandates) {}

    public function index(Member $member): JsonResponse
    {
        $this->authorize('members.view');

        return response()->json(['data' => $member->mandates->map(fn ($m) => $this->values($m))]);
    }

    public function store(Request $request, Member $member): JsonResponse
    {
        $this->authorize('mandates.write');

        return response()->json(['data' => $this->values($this->mandates->create($member, $request->all()))], 201);
    }

    public function update(Request $request, SepaMandate $mandate): JsonResponse
    {
        $this->authorize('mandates.write');

        return response()->json(['data' => $this->values($this->mandates->update($mandate, $request->all()))]);
    }

    public function destroy(SepaMandate $mandate): JsonResponse
    {
        $this->authorize('mandates.write');
        $this->mandates->delete($mandate);

        return response()->json(null, 204);
    }

    private function values(SepaMandate $m): array
    {
        return [
            'id' => $m->id, 'member_id' => $m->member_id, 'reference' => $m->reference,
            'signed_on' => $m->signed_on->toDateString(), 'revoked_on' => $m->revoked_on?->toDateString(),
            'active' => $m->revoked_on === null,
        ];
    }
}

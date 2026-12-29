<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeeResource;
use App\Models\FeeYear;
use App\Models\Member;
use App\Models\MemberFee;
use App\Models\Payment;
use App\Services\FeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    public function __construct(private FeeService $fees) {}

    public function show(MemberFee $fee): JsonResponse
    {
        $this->authorize('fees.view');

        return response()->json(['data' => (new FeeResource($fee->load(['member', 'feeYear', 'payments'])))->resolve()]);
    }

    /** Shows how a member's fee for a year would be calculated now (REQ-009). */
    public function preview(Member $member, FeeYear $feeYear): JsonResponse
    {
        $this->authorize('fees.view');
        $result = $this->fees->preview($member, $feeYear);

        return response()->json(['data' => $result ? [
            'category' => $result->category->value, 'months' => $result->months, 'discount_months' => $result->discountMonths,
            'amount_cents' => $result->amountCents, 'breakdown' => $result->lines, 'hints' => $result->hints,
        ] : null]);
    }

    public function storeManual(Request $request, Member $member): JsonResponse
    {
        $this->authorize('fees.write');
        $fee = $this->fees->createManual($member, $request->all());

        return response()->json(['data' => (new FeeResource($fee->load(['member', 'feeYear', 'payments'])))->resolve()], 201);
    }

    public function override(Request $request, MemberFee $fee): JsonResponse
    {
        $this->authorize('fees.write');
        $this->fees->override($fee, $request->all());

        return $this->show($fee->fresh());
    }

    public function resetOverride(MemberFee $fee): JsonResponse
    {
        $this->authorize('fees.write');
        $this->fees->resetOverride($fee);

        return $this->show($fee->fresh());
    }

    public function destroy(MemberFee $fee): JsonResponse
    {
        $this->authorize('fees.write');
        $this->fees->deleteFee($fee);

        return response()->json(null, 204);
    }

    public function storePayment(Request $request, MemberFee $fee): JsonResponse
    {
        $this->authorize('payments.write');
        $this->fees->addPayment($fee, $request->all());

        return response()->json(['data' => (new FeeResource($fee->fresh()->load(['member', 'feeYear', 'payments'])))->resolve()], 201);
    }

    public function destroyPayment(Payment $payment): JsonResponse
    {
        $this->authorize('payments.write');
        $fee = $payment->fee;
        $this->fees->deletePayment($payment);

        return response()->json(['data' => (new FeeResource($fee->fresh()->load(['member', 'feeYear', 'payments'])))->resolve()]);
    }
}

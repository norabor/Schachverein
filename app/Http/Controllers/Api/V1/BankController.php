<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Support\Iban;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Checks an IBAN and suggests BIC and bank name where the bank is known (REQ-005). */
class BankController extends Controller
{
    public function lookup(Request $request): JsonResponse
    {
        $this->authorize('bank.view');
        $iban = Iban::normalize((string) $request->query('iban'));
        if (! $iban || ($error = Iban::error($iban))) {
            throw ValidationException::withMessages(['iban' => $error ?? 'Bitte eine IBAN angeben.']);
        }
        $code = Iban::bankCode($iban);
        $bank = $code ? Bank::where('country', substr($iban, 0, 2))->where('bank_code', $code)->first() : null;

        return response()->json(['data' => [
            'iban' => $iban,
            'iban_formatted' => Iban::format($iban),
            'valid' => true,
            'bank_code' => $code,
            'bic' => $bank?->bic,
            'bank_name' => $bank?->name,
            'found' => $bank !== null,
        ]]);
    }
}

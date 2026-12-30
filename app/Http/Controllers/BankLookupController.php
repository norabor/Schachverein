<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Suggests BIC and bank name for an IBAN (REQ-005). Only the bank code is
 * looked at, and the IBAN is sent by POST so it never appears in web server
 * logs.
 */
class BankLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $bank = Bank::forIban((string) $request->input('iban'));

        return response()->json($bank === null ? ['found' => false] : [
            'found' => true,
            'bic' => $bank->bic,
            'bank_name' => $bank->name,
        ]);
    }
}

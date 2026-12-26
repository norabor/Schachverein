<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case DirectDebit = 'direct_debit';
    case BankTransfer = 'bank_transfer';
}

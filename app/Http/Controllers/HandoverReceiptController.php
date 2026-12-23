<?php

namespace App\Http\Controllers;

use App\Models\AllocationItem;
use Illuminate\View\View;

class HandoverReceiptController extends Controller
{
    public function show(string $token): View
    {
        $allocation = AllocationItem::with(['catalogItem', 'sourcePosko', 'targetPosko'])
            ->where('handover_token', $token)
            ->where('decision', 'EXECUTED')
            ->firstOrFail();

        return view('receipts.handover', compact('allocation'));
    }
}

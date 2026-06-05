<?php

namespace App\Http\Controllers;

use App\Http\Resources\PayoutResource;
use App\Models\TradeIn;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PayoutController extends Controller
{
    public function show(Request $request, TradeIn $tradeIn)
    {
        if ($tradeIn->customer_id !== $request->user()->id) {
            throw new AccessDeniedHttpException('Not your trade-in.');
        }

        $payout = $tradeIn->payout;
        if (! $payout) {
            throw new NotFoundHttpException('No payout for this trade-in yet.');
        }

        return PayoutResource::make($payout);
    }
}

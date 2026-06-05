<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateTradeInRequest;
use App\Http\Requests\UpdateTradeInStatusRequest;
use App\Http\Resources\TradeInResource;
use App\Models\DeviceCatalog;
use App\Models\TradeIn;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class TradeInController extends Controller
{
    public function __construct(private readonly PricingService $pricing) {}

    public function index(Request $request)
    {
        return TradeInResource::collection(
            TradeIn::with('device')
                ->where('customer_id', $request->user()->id)
                ->latest()
                ->paginate(20),
        );
    }

    public function store(CreateTradeInRequest $request)
    {
        $data = $request->validated();
        $device = DeviceCatalog::findOrFail($data['device_catalog_id']);

        $tradeIn = TradeIn::create([
            ...$data,
            'customer_id' => $request->user()->id,
            'status' => 'quote_pending',
            'offered_price' => $this->pricing->calculate($device, $data['condition_self_reported']),
            'idempotency_key' => $request->header('X-Idempotency-Key'),
        ]);

        return TradeInResource::make($tradeIn->load('device'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, TradeIn $tradeIn)
    {
        $this->ensureOwns($request, $tradeIn);

        return TradeInResource::make($tradeIn->load(['device', 'payout']));
    }

    public function updateStatus(UpdateTradeInStatusRequest $request, TradeIn $tradeIn)
    {
        $this->ensureOwns($request, $tradeIn);

        $tradeIn->transitionTo($request->validated('status'));

        return TradeInResource::make($tradeIn->load('device'));
    }

    private function ensureOwns(Request $request, TradeIn $tradeIn): void
    {
        if ($tradeIn->customer_id !== $request->user()->id) {
            throw new AccessDeniedHttpException('Not your trade-in.');
        }
    }
}

<?php

namespace App\Exceptions;

use Illuminate\Http\Response;
use RuntimeException;

class InvalidTradeInTransitionException extends RuntimeException
{
    public function __construct(public readonly string $from, public readonly string $to)
    {
        parent::__construct("Invalid trade-in transition: {$from} → {$to}");
    }

    public function render()
    {
        return response()->json([
            'message' => $this->getMessage(),
            'from' => $this->from,
            'to' => $this->to,
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}

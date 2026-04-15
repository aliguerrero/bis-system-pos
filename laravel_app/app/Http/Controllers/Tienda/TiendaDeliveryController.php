<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Support\TiendaOnlineOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TiendaDeliveryController extends Controller
{
    public function __construct(
        private readonly TiendaOnlineOrderService $orderService
    ) {
    }

    public function index(Request $request): View
    {
        $payload = $this->orderService->listDeliveryDashboard((int) ($request->user()?->id ?? 0));

        return view('tienda.delivery-panel', [
            'bootstrap' => $payload['data'] ?? [
                'profile' => null,
                'available_orders' => [],
                'assigned_orders' => [],
            ],
            'message' => $payload['message'] ?? '',
            'allowed' => (bool) ($payload['ok'] ?? false),
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $payload = $this->orderService->listDeliveryDashboard((int) ($request->user()?->id ?? 0));

        return response()->json([
            'ok' => (bool) ($payload['ok'] ?? false),
            'message' => $payload['message'] ?? '',
            'data' => $payload['data'] ?? null,
        ], (int) ($payload['status'] ?? 422));
    }

    public function take(Request $request, int $order): JsonResponse
    {
        $payload = $this->orderService->takeOrder($order, (int) ($request->user()?->id ?? 0));

        return response()->json([
            'ok' => (bool) ($payload['ok'] ?? false),
            'message' => $payload['message'] ?? '',
            'data' => $payload['data'] ?? null,
        ], (int) ($payload['status'] ?? 422));
    }

    public function updateState(Request $request, int $order): JsonResponse
    {
        $payload = $request->validate([
            'estado' => ['required', 'string', 'max:32'],
        ]);

        $result = $this->orderService->updateDeliveryState(
            $order,
            (int) ($request->user()?->id ?? 0),
            trim((string) $payload['estado'])
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? '',
            'data' => $result['data'] ?? null,
        ], (int) ($result['status'] ?? 422));
    }

    public function collect(Request $request, int $order): JsonResponse
    {
        $payload = $request->validate([
            'payment' => ['required', 'array'],
            'payment.method' => ['required', 'string', 'max:80'],
            'payment.reference' => ['nullable', 'string', 'max:80'],
            'payment.amount_ves' => ['required', 'numeric', 'gt:0'],
            'payment.note' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->orderService->collectAndCompleteDelivery(
            $order,
            (int) ($request->user()?->id ?? 0),
            $payload
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? '',
            'data' => $result['data'] ?? null,
        ], (int) ($result['status'] ?? 422));
    }
}

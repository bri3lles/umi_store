<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Services\RajaOngkirService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ShippingController extends Controller
{
    public function destinations(Request $request, RajaOngkirService $ro): JsonResponse
    {
        $term = $request->validate(['search' => 'required|string|min:3|max:60'])['search'];

        try {
            return response()->json($ro->searchDestination($term));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Layanan ongkir tidak dapat dihubungi.'], 502);
        }
    }

    public function cost(Request $request, RajaOngkirService $ro): JsonResponse
    {
        $items = CartItem::where('user_id', $request->user()->id)
            ->where('selected', true)
            ->with('product.productVariants')->get()
            ->filter->isAvailable();

        if ($items->isEmpty()) {
            return response()->json(['message' => 'Tidak ada produk terpilih.'], 422);
        }

        try {
            return response()->json($ro->quoteForCart($request->user()->destination_id, $items));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Layanan ongkir tidak dapat dihubungi.'], 502);
        }
    }
}
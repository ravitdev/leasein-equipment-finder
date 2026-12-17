<?php

namespace App\Http\Controllers;

use App\Http\Requests\ValidateEquipmentCodesRequest;
use App\Models\Equipment;
use Illuminate\Http\JsonResponse;

class EquipmentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Equipment::query()->orderBy('codigo')->get());
    }

    public function validateCodes(ValidateEquipmentCodesRequest $request): JsonResponse
    {
        $codes = $request->codes();
        $existing = Equipment::query()->whereIn('codigo', $codes)->pluck('codigo')->flip();
        $found = [];
        $missing = [];

        foreach ($codes as $code) {
            if ($existing->has($code)) {
                $found[] = $code;
            } else {
                $missing[] = $code;
            }
        }

        return response()->json([
            'encontrados' => $found,
            'no_encontrados' => $missing,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    /** Processo vivo; não depende de banco nem de APIs externas. */
    public function live(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }

    /** Aplicação pronta; APIs musicais não são requisito de prontidão. */
    public function ready(): JsonResponse
    {
        try {
            DB::select('select 1');
        } catch (\Throwable) {
            return response()->json(['status' => 'unavailable'], 503);
        }

        return response()->json(['status' => 'ok']);
    }
}

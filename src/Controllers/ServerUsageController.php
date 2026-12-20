<?php

namespace WebduoNederland\BackboneAgent\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use WebduoNederland\BackboneAgent\Actions\GetServerUsage;

class ServerUsageController
{
    public function get(): JsonResponse
    {
        try {
            $data = app(GetServerUsage::class)->get();
        } catch (Exception $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => $data,
        ]);
    }
}

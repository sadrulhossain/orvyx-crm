<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DemoController extends Controller
{
    /** Whether this is the demo site (the admin shows a "Sample data" notice when it is) */
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => ['enabled' => (bool) config('demo.enabled')]]);
    }
}

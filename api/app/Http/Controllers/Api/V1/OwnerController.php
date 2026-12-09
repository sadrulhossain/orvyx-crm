<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class OwnerController extends Controller
{
    /** List the people a record can be assigned to (id and name of active users) */
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => User::query()->whereNull('suspended_at')->orderBy('name')->get(['id', 'name'])]);
    }
}

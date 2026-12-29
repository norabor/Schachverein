<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/** Machine-readable API description (REQ-017), published with the website. */
class OpenApiController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(self::spec(), 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function spec(): array
    {
        return require resource_path('openapi/v1.php');
    }
}

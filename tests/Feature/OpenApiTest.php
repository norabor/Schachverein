<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\OpenApiController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** REQ-017: the published API description is kept in step with the routes. */
class OpenApiTest extends TestCase
{
    public function test_every_api_route_is_described_and_every_description_has_a_route(): void
    {
        $spec = OpenApiController::spec();
        $documented = [];
        foreach ($spec['paths'] as $path => $methods) {
            foreach (array_keys($methods) as $method) {
                $documented[] = strtoupper($method).' '.$path;
            }
        }
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }
            $path = '/'.preg_replace('/\{(\w+)(:\w+)?\}/', '{$1}', substr($route->uri(), strlen('api/v1/')));
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $routes[] = $method.' '.$path;
            }
        }
        sort($documented);
        sort($routes);
        $this->assertSame([], array_values(array_diff($routes, $documented)), 'Routes missing in resources/openapi/v1.php');
        $this->assertSame([], array_values(array_diff($documented, $routes)), 'Described paths without a route');
    }

    public function test_spec_is_published(): void
    {
        $this->getJson('/api/v1/openapi.json')->assertOk()->assertJsonPath('openapi', '3.1.0');
    }
}

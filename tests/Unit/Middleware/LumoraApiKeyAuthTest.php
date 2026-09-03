<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\LumoraApiKeyAuth;
use App\Repositories\Interfaces\LumoraApiKeyRepositoryInterface;
use Illuminate\Http\Request;
use Tests\TestCase;

class LumoraApiKeyAuthTest extends TestCase
{
    /**
     * @param  array<string, string[]>  $keysByPartner
     */
    private function fakeRepository(array $keysByPartner): LumoraApiKeyRepositoryInterface
    {
        return new class($keysByPartner) implements LumoraApiKeyRepositoryInterface
        {
            /** @var array<int, array{0: string, 1: string}> */
            public array $touched = [];

            public function __construct(private array $keysByPartner) {}

            public function getActiveKeys(string $partner): array
            {
                return $this->keysByPartner[$partner] ?? [];
            }

            public function touchLastUsed(string $partner, string $apiKey): void
            {
                $this->touched[] = [$partner, $apiKey];
            }
        };
    }

    public function test_rejects_request_with_no_header(): void
    {
        $middleware = new LumoraApiKeyAuth($this->fakeRepository(['affnet' => ['correct-secret']]));
        $request = Request::create('/checkEmail', 'POST');

        $response = $middleware->handle($request, fn ($req) => 'should not reach here', 'affnet');

        $this->assertEquals(401, $response->getStatusCode());
    }

    public function test_rejects_request_with_wrong_key(): void
    {
        $middleware = new LumoraApiKeyAuth($this->fakeRepository(['affnet' => ['correct-secret']]));
        $request = Request::create('/checkEmail', 'POST');
        $request->headers->set('X-Lumora-Api-Key', 'wrong-secret');

        $response = $middleware->handle($request, fn ($req) => 'should not reach here', 'affnet');

        $this->assertEquals(401, $response->getStatusCode());
    }

    public function test_rejects_all_requests_when_partner_has_no_active_keys(): void
    {
        $middleware = new LumoraApiKeyAuth($this->fakeRepository([]));
        $request = Request::create('/checkEmail', 'POST');
        $request->headers->set('X-Lumora-Api-Key', '');

        $response = $middleware->handle($request, fn ($req) => 'should not reach here', 'affnet');

        $this->assertEquals(401, $response->getStatusCode());
    }

    public function test_allows_request_with_correct_key(): void
    {
        $middleware = new LumoraApiKeyAuth($this->fakeRepository(['affnet' => ['correct-secret']]));
        $request = Request::create('/checkEmail', 'POST');
        $request->headers->set('X-Lumora-Api-Key', 'correct-secret');

        $result = $middleware->handle($request, fn ($req) => 'passed through', 'affnet');

        $this->assertEquals('passed through', $result);
    }

    public function test_key_valid_for_one_partner_is_rejected_for_another(): void
    {
        $middleware = new LumoraApiKeyAuth($this->fakeRepository([
            'affnet' => ['affnet-secret'],
            'lumora_app' => ['my-lumora-secret'],
        ]));
        $request = Request::create('/checkEmail', 'POST');
        $request->headers->set('X-Lumora-Api-Key', 'my-lumora-secret');

        $response = $middleware->handle($request, fn ($req) => 'should not reach here', 'affnet');

        $this->assertEquals(401, $response->getStatusCode());
    }

    public function test_allows_second_active_key_during_rotation_overlap(): void
    {
        $middleware = new LumoraApiKeyAuth($this->fakeRepository(['affnet' => ['old-secret', 'new-secret']]));
        $request = Request::create('/checkEmail', 'POST');
        $request->headers->set('X-Lumora-Api-Key', 'new-secret');

        $result = $middleware->handle($request, fn ($req) => 'passed through', 'affnet');

        $this->assertEquals('passed through', $result);
    }

    public function test_touches_last_used_on_successful_auth(): void
    {
        $repository = $this->fakeRepository(['affnet' => ['correct-secret']]);
        $middleware = new LumoraApiKeyAuth($repository);
        $request = Request::create('/checkEmail', 'POST');
        $request->headers->set('X-Lumora-Api-Key', 'correct-secret');

        $middleware->handle($request, fn ($req) => 'passed through', 'affnet');

        $this->assertSame([['affnet', 'correct-secret']], $repository->touched);
    }

    public function test_global_toggle_off_lets_request_through_without_any_key(): void
    {
        config(['services.lumora_api_key.enabled' => false]);

        $middleware = new LumoraApiKeyAuth($this->fakeRepository([]));
        $request = Request::create('/checkEmail', 'POST');

        $result = $middleware->handle($request, fn ($req) => 'passed through', 'lumora_app');

        $this->assertSame('passed through', $result);
    }
}

<?php

namespace Tests\Unit;

use App\Engineering\ApiErrors;
use App\Engineering\RequestSelfReviewDenied;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ApiDebugDiagnosticsTest extends TestCase
{
    private function request(): Request
    {
        $request = Request::create('/api/v1/client-requests/4/verify', 'POST', ['password' => 'fixture-do-not-log']);
        $request->attributes->set('engineering_request_id', 'fixture-request-id');
        $request->setUserResolver(fn () => (new User)->forceFill(['id' => 7]));

        return $request;
    }

    public function test_local_trial_debug_logs_only_bounded_metadata(): void
    {
        $this->app->instance('env', 'local');
        config(['app.debug' => true, 'engineering.trial_database' => true]);
        Log::shouldReceive('debug')->once()->with('engineering.api.forbidden', [
            'request_id' => 'fixture-request-id', 'actor_id' => 7,
            'route' => null, 'reason' => 'request_self_review',
        ]);

        $response = ApiErrors::render(new RequestSelfReviewDenied, $this->request());
        $this->assertSame(403, $response->status());
        $this->assertSame('FORBIDDEN', $response->getData(true)['code']);
        $this->assertSame((new RequestSelfReviewDenied)->getMessage(), $response->getData(true)['message']);
        $this->assertSame(['message', 'code', 'request_id'], array_keys($response->getData(true)));
        $this->assertStringNotContainsString('fixture-do-not-log', $response->getContent());
    }

    public function test_generic_forbidden_does_not_expose_internal_details_with_debug_enabled(): void
    {
        $this->app->instance('env', 'local');
        config(['app.debug' => true, 'engineering.trial_database' => true]);
        Log::shouldReceive('debug')->once()->with('engineering.api.forbidden', [
            'request_id' => 'fixture-request-id', 'actor_id' => 7,
            'route' => null, 'reason' => 'forbidden',
        ]);

        $response = ApiErrors::render(new HttpException(403, 'fixture-private-detail'), $this->request());
        $this->assertSame('Akses ditolak.', $response->getData(true)['message']);
        $this->assertStringNotContainsString('fixture-private-detail', $response->getContent());
    }

    public function test_debug_metadata_is_disabled_outside_local_trial(): void
    {
        $this->app->instance('env', 'production');
        config(['app.debug' => true, 'engineering.trial_database' => true]);
        Log::shouldReceive('debug')->never();
        $response = ApiErrors::render(new RequestSelfReviewDenied, $this->request());
        $this->assertSame(403, $response->status());
    }
}

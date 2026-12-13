<?php

namespace Tests\Feature\Face;

use App\Domain\Face\FaceVerifier;
use App\Domain\Face\FakeFaceVerifier;
use App\Domain\Face\RemoteFaceVerifier;
use App\Providers\AppServiceProvider;
use Tests\TestCase;

class FaceVerifierBindingTest extends TestCase
{
    public function test_the_fake_verifier_is_bound_in_the_testing_environment(): void
    {
        $this->assertInstanceOf(FakeFaceVerifier::class, $this->app->make(FaceVerifier::class));
    }

    public function test_the_fake_verifier_is_not_bound_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->app->forgetInstance(FaceVerifier::class);

        (new AppServiceProvider($this->app))->register();

        $resolved = $this->app->make(FaceVerifier::class);

        $this->assertInstanceOf(RemoteFaceVerifier::class, $resolved);
        $this->assertNotInstanceOf(FakeFaceVerifier::class, $resolved);
    }
}

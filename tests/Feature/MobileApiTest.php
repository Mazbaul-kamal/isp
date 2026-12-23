<?php

use App\Modules\Mobile\MobileAccess;

it('requires authentication for customer and field records', function (string $endpoint) {
    $this->getJson($endpoint)->assertUnauthorized();
})->with(['/api/v1/customer/home', '/api/v1/field/home', '/api/user']);

it('accepts current field credentials on both profile endpoints', function (string $endpoint) {
    $user = userWithRole('Collector');
    $token = $user->createToken('field', ['field', MobileAccess::credentialVersion($user)]);

    $this->withToken($token->plainTextToken)->getJson($endpoint)->assertOk();
})->with(['/api/v1/field/home', '/api/user']);

it('requires fresh field credentials after a password change', function (string $endpoint) {
    $user = userWithRole('Collector');
    $token = $user->createToken('field', ['field', MobileAccess::credentialVersion($user)]);
    $user->update(['password' => 'updated-test-password']);

    $this->withToken($token->plainTextToken)->getJson($endpoint)->assertUnauthorized();
})->with(['/api/v1/field/home', '/api/user']);

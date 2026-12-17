<?php

use App\Models\IamUnitKerja;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function makeIamJwt(array $payload, string $rawSecret): string
{
    $encode = static fn (array $data): string => rtrim(strtr(base64_encode(json_encode($data, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $signingInput = $encode($header).'.'.$encode($payload);
    $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $signingInput, $rawSecret, true)), '+/', '-_'), '=');

    return $signingInput.'.'.$signature;
}

it('returns sso config according to iam enabled flag', function (): void {
    Config::set('iam.enabled', false);

    $this->getJson('/api/v1/auth/sso/config')
        ->assertOk()
        ->assertJsonPath('data.enabled', false)
        ->assertJsonPath('data.login_url', null)
        ->assertJsonPath('data.local_login_allowed', true);

    Config::set('iam.enabled', true);
    Config::set('iam.base_url', 'http://iam.test:8110');

    $this->getJson('/api/v1/auth/sso/config')
        ->assertOk()
        ->assertJsonPath('data.enabled', true)
        ->assertJsonPath('data.login_url', route('api.v1.auth.sso.login'))
        ->assertJsonPath('data.logout_url', 'http://iam.test:8110/logout')
        ->assertJsonPath('data.local_login_allowed', false);
});

it('redirects to iam server on sso login when enabled', function (): void {
    Config::set('iam.enabled', false);
    $this->getJson('/api/v1/auth/sso/login')->assertStatus(409);

    Config::set('iam.enabled', true);
    Config::set('iam.base_url', 'http://iam.test:8110');
    Config::set('iam.app_key', 'simple-plan');

    $response = $this->get('/api/v1/auth/sso/login');

    $response->assertRedirect();
    $location = $response->headers->get('Location');
    expect($location)->toStartWith('http://iam.test:8110/sso/redirect?app=simple-plan&callback=');
});

it('handles sso callback with base64 jwt secret and exchanges code for sanctum token', function (): void {
    $rawSecret = random_bytes(32);

    Config::set('app.frontend_url', 'http://fe.test:7410');
    Config::set('iam.enabled', true);
    Config::set('iam.app_key', 'simple-plan');
    Config::set('iam.issuer', 'http://iam.test:8110');
    Config::set('iam.jwt_secret', 'base64:'.base64_encode($rawSecret));
    Config::set('iam.identifier_field', 'nip');
    Config::set('iam.sync_roles', true);
    Config::set('iam.sync_unit_kerja', true);

    $jwt = makeIamJwt([
        'sub' => 'iam-user-101',
        'name' => 'Budi Santoso',
        'email' => 'budi@rsch.local',
        'nip' => '199001012020011001',
        'app_key' => 'simple-plan',
        'iss' => 'http://iam.test:8110',
        'exp' => now()->addMinutes(5)->timestamp,
        'roles' => ['petugas-tik'],
        'unit_kerja' => [['unit_name' => 'Instalasi TI']],
    ], $rawSecret);

    $callbackResponse = $this->get('/api/v1/auth/sso/callback?token='.urlencode($jwt));

    $callbackResponse->assertRedirect();
    $location = (string) $callbackResponse->headers->get('Location');
    expect($location)->toStartWith('http://fe.test:7410/sso/callback?code=');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    $code = $query['code'] ?? '';
    expect($code)->not->toBeEmpty();

    $exchangeResponse = $this->postJson('/api/v1/auth/sso/exchange', [
        'code' => $code,
        'device_name' => 'pest-test',
    ]);

    $exchangeResponse->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.nama', 'Budi Santoso')
        ->assertJsonPath('user.unit_user', 'Instalasi TI')
        ->assertJsonPath('user.role', 'petugas-tik');

    expect($exchangeResponse->json('token'))->not->toBeEmpty();

    $user = User::where('nip', '199001012020011001')->first();
    expect($user)->not->toBeNull()
        ->and($user->iam_id)->toBe('iam-user-101')
        ->and($user->hasRole('petugas-tik'))->toBeTrue()
        ->and($user->unit?->unit_name)->toBe('Instalasi TI');

    // One-time code cannot be reused
    $this->postJson('/api/v1/auth/sso/exchange', ['code' => $code])
        ->assertStatus(422);
});

it('returns sso_logout_url on logout when sso is enabled', function (): void {
    Config::set('iam.enabled', true);
    Config::set('iam.base_url', 'http://iam.test:8110');

    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/auth/logout')
        ->assertOk()
        ->assertJsonPath('sso_logout_url', 'http://iam.test:8110/logout');
});

it('syncs user, roles_by_app, and unit string from iam-server token claims and updates on re-login', function (): void {
    $rawSecret = random_bytes(32);

    Config::set('app.frontend_url', 'http://fe.test:7410');
    Config::set('iam.enabled', true);
    Config::set('iam.app_key', 'simple-plan');
    Config::set('iam.issuer', 'http://iam.test:8100');
    Config::set('iam.jwt_secret', 'base64:'.base64_encode($rawSecret));
    Config::set('iam.identifier_field', 'nip');
    Config::set('iam.sync_roles', true);
    Config::set('iam.sync_unit_kerja', true);

    // 1. Initial login matching iam-server TokenClaims format (roles_by_app + unit string)
    $firstJwt = makeIamJwt([
        'sub' => 1,
        'nip' => '0000.00000',
        'email' => 'admin@rsch.local',
        'name' => 'Administrator IAM',
        'apps' => ['simple-plan'],
        'roles_by_app' => [
            'simple-plan' => ['super-admin'],
            'siimut' => ['super_admin'],
        ],
        'unit' => 'Manajemen RS',
        'app' => 'simple-plan',
        'iss' => 'http://iam.test:8100',
        'exp' => now()->addMinutes(5)->timestamp,
    ], $rawSecret);

    $firstCallback = $this->get('/api/v1/auth/sso/callback?token='.urlencode($firstJwt));
    $firstCallback->assertRedirect();

    $user = User::where('nip', '0000.00000')->first();
    expect($user)->not->toBeNull()
        ->and($user->iam_id)->toBe('1')
        ->and($user->name)->toBe('Administrator IAM')
        ->and($user->hasRole('super-admin'))->toBeTrue()
        ->and($user->hasRole('super_admin'))->toBeFalse()
        ->and($user->unit?->unit_name)->toBe('Manajemen RS');

    // 2. Re-login with updated role and unit
    $secondJwt = makeIamJwt([
        'sub' => 1,
        'nip' => '0000.00000',
        'email' => 'admin@rsch.local',
        'name' => 'Administrator IAM Updated',
        'apps' => ['simple-plan'],
        'roles_by_app' => [
            'simple-plan' => ['petugas-tik'],
        ],
        'unit' => 'Instalasi TI',
        'app' => 'simple-plan',
        'iss' => 'http://iam.test:8100',
        'exp' => now()->addMinutes(5)->timestamp,
    ], $rawSecret);

    $this->get('/api/v1/auth/sso/callback?token='.urlencode($secondJwt))->assertRedirect();

    $user->refresh();
    expect($user->name)->toBe('Administrator IAM Updated')
        ->and($user->hasRole('super-admin'))->toBeFalse()
        ->and($user->hasRole('petugas-tik'))->toBeTrue()
        ->and($user->unit?->unit_name)->toBe('Instalasi TI');
});

// it('syncs unit_kerja and user unit_id via iam backchannel push endpoints', function (): void {
//     $rawSecret = random_bytes(32);

//     Config::set('iam.enabled', true);
//     Config::set('iam.app_key', 'simple-plan');
//     Config::set('iam.issuer', 'http://iam.test:8100');
//     Config::set('iam.jwt_secret', 'base64:'.base64_encode($rawSecret));
//     Config::set('iam.identifier_field', 'nip');
//     Config::set('iam.backchannel_method', 'jwt');
//     Config::set('iam.backchannel_verify', true);
//     Config::set('iam.sync_unit_kerja', true);
//     Config::set('iam.unit_kerja_model', IamUnitKerja::class);
//     Config::set('iam.user_sync_from_iam_allow_create', true);

//     $backchannelJwt = makeIamJwt([
//         'sub' => 0,
//         'app' => 'simple-plan',
//         'iss' => 'http://iam.test:8100',
//         'exp' => now()->addMinutes(5)->timestamp,
//         'type' => 'backchannel',
//     ], $rawSecret);

//     $user = User::factory()->create([
//         'nip' => '0715.021240',
//         'email' => 'agungsunaryo@example.com',
//         'name' => 'Agung Sunaryo',
//         'unit_id' => null,
//     ]);

//     // 1. Push unit kerja master + relation
//     $this->withToken($backchannelJwt)
//         ->postJson('/api/manage-unit-kerja/api/iam/push-unit-kerja?app_key=simple-plan', [
//             'units' => [
//                 [
//                     'unit_name' => 'TIK',
//                     'slug' => 'tik',
//                     'description' => 'Teknologi Informasi dan Komunikasi',
//                 ],
//             ],
//             'user_unit_kerja' => [
//                 [
//                     'user_nip' => '0715.021240',
//                     'unit_slug' => 'tik',
//                 ],
//             ],
//         ])
//         ->assertOk()
//         ->assertJsonPath('success', true);

//     $user->refresh();
//     $localUnit = Unit::where('slug', 'tik')->first();

//     expect($localUnit)->not->toBeNull()
//         ->and($localUnit->unit_name)->toBe('TIK')
//         ->and($user->unit_id)->toBe($localUnit->id)
//         ->and($user->unitKerjas()->where('slug', 'tik')->exists())->toBeTrue();

//     // 2. Push users with updated unit_kerja
//     IamUnitKerja::create([
//         'unit_name' => 'Kepegawaian & Diklat',
//         'slug' => 'kepegawaian-diklat',
//         'description' => 'Kepegawaian',
//     ]);

//     $this->withToken($backchannelJwt)
//         ->postJson('/api/iam/push-users?app_key=simple-plan', [
//             'app_key' => 'simple-plan',
//             'users' => [
//                 [
//                     'id' => 56,
//                     'nip' => '0715.021240',
//                     'email' => 'agungsunaryo@example.com',
//                     'name' => 'Agung Sunaryo, S.Kom',
//                     'status' => 'active',
//                     'apps' => ['simple-plan'],
//                     'roles_by_app' => ['simple-plan' => ['petugas-tik']],
//                     'unit_kerja' => ['Kepegawaian & Diklat'],
//                 ],
//             ],
//         ])
//         ->assertOk()
//         ->assertJsonPath('success', true);

//     $user->refresh();
//     $newUnit = Unit::where('slug', 'kepegawaian-diklat')->first();

//     expect($newUnit)->not->toBeNull()
//         ->and($user->unit_id)->toBe($newUnit->id)
//         ->and($user->unit?->unit_name)->toBe('Kepegawaian & Diklat');
// });

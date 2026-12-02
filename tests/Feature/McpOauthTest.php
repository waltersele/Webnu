<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Conector de Claude (claude.ai → Conectores) con OAuth del núcleo. */
class McpOauthTest extends TestCase
{
    use RefreshDatabase;

    public function test_discovery_metadata_is_published(): void
    {
        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()
            ->assertJsonPath('authorization_endpoint', url('/oauth/authorize'))
            ->assertJsonPath('token_endpoint', url('/oauth/token'))
            ->assertJsonPath('registration_endpoint', url('/oauth/register'));

        $this->getJson('/.well-known/oauth-protected-resource/api/v1/mcp')->assertOk();
    }

    public function test_claude_can_register_itself_with_its_callback(): void
    {
        $this->postJson('/oauth/register', [
            'client_name' => 'Claude',
            'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback'],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'token_endpoint_auth_method' => 'none',
        ])->assertCreated()->assertJsonStructure(['client_id']);

        $this->postJson('/oauth/register', [
            'client_name' => 'Otro',
            'redirect_uris' => ['https://evil.example/callback'],
            'token_endpoint_auth_method' => 'none',
        ])->assertStatus(400);
    }

    public function test_authorize_sends_guests_to_the_webnu_login(): void
    {
        $this->get('/oauth/authorize?response_type=code&client_id=x&code_challenge=abc&code_challenge_method=S256')
            ->assertRedirect('/login');
    }

    public function test_mcp_without_credentials_points_to_the_oauth_metadata(): void
    {
        $response = $this->postJson('/api/v1/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();

        $this->assertStringContainsString('resource_metadata', (string) $response->headers->get('WWW-Authenticate'));
    }
}

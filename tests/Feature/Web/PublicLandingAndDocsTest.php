<?php

namespace Tests\Feature\Web;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PublicLandingAndDocsTest extends TestCase
{
    public function test_public_landing_page_displays_api_portal_guides_and_downloads(): void
    {
        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('Kelola API v1')
            ->assertSee('/api/v1/auth/register')
            ->assertSee('Firebase Cloud Messaging (FCM)')
            ->assertSee('Dokumentasi API (Stoplight)')
            ->assertSee('Trade-Off Keamanan')
            ->assertDontSee('admin@kelola.test')
            ->assertSee(route('downloads.postman-collection'))
            ->assertSee(route('downloads.postman-environment'))
            ->assertSee(route('downloads.openapi'))
            ->assertSee('401 Unauthorized')
            ->assertSee('403 Forbidden')
            ->assertSee('422 Unprocessable');
    }

    public function test_login_page_uses_stoplight_label_and_has_no_prefilled_credentials(): void
    {
        $this->withoutVite()
            ->get('/login')
            ->assertOk()
            ->assertSee('Dokumentasi API (Stoplight)')
            ->assertDontSee('Swagger Docs')
            ->assertDontSee('Quick Login')
            ->assertDontSee('admin@kelola.test');
    }

    public function test_download_endpoints_return_valid_json_artifacts(): void
    {
        $collectionResponse = $this->get(route('downloads.postman-collection'))
            ->assertOk()
            ->assertHeader('content-type', 'application/json; charset=UTF-8');

        $collection = json_decode($collectionResponse->baseResponse->getFile()->getContent(), true);
        $this->assertSame('Kelola Backend API v1', $collection['info']['name'] ?? null);

        $environment = $this->get(route('downloads.postman-environment'))
            ->assertOk()
            ->json();

        $baseUrlEntry = collect($environment['values'] ?? [])->firstWhere('key', 'base_url');
        $this->assertNotNull($baseUrlEntry);
        $this->assertStringEndsWith('/api/v1', $baseUrlEntry['value']);

        $emailEntry = collect($environment['values'] ?? [])->firstWhere('key', 'user_email');
        $passwordEntry = collect($environment['values'] ?? [])->firstWhere('key', 'user_password');
        $this->assertSame('', $emailEntry['value'] ?? null);
        $this->assertSame('', $passwordEntry['value'] ?? null);

        $openapiResponse = $this->get(route('downloads.openapi'))
            ->assertOk();

        $openapi = json_decode($openapiResponse->baseResponse->getFile()->getContent(), true);
        $this->assertArrayHasKey('paths', $openapi);
        $this->assertArrayHasKey('components', $openapi);
    }

    public function test_generated_openapi_document_has_accurate_envelopes_and_normalized_operation_ids(): void
    {
        Config::set('scramble.public_docs', true);

        $doc = $this->getJson('/docs/api.json')
            ->assertOk()
            ->json();

        $this->assertSame('v1.users.index', $doc['paths']['/api/v1/users']['get']['operationId'] ?? null);
        $this->assertSame('v1.items.index', $doc['paths']['/api/v1/items']['get']['operationId'] ?? null);

        $login200Schema = $doc['paths']['/api/v1/auth/login']['post']['responses']['200']['content']['application/json']['schema'] ?? [];
        $this->assertSame('object', $login200Schema['type'] ?? null);
        $this->assertArrayHasKey('success', $login200Schema['properties'] ?? []);
        $this->assertArrayHasKey('message', $login200Schema['properties'] ?? []);
        $this->assertArrayHasKey('data', $login200Schema['properties'] ?? []);

        $items200Schema = $doc['paths']['/api/v1/items']['get']['responses']['200']['content']['application/json']['schema'] ?? [];
        $this->assertSame('object', $items200Schema['type'] ?? null);
        $this->assertArrayHasKey('meta', $items200Schema['properties'] ?? []);
        $this->assertArrayHasKey('links', $items200Schema['properties'] ?? []);

        $syncMetadataType = $doc['components']['schemas']['SyncPushRequest']['properties']['items']['items']['properties']['payload']['properties']['metadata']['type'] ?? null;
        $this->assertSame(['object', 'null'], $syncMetadataType);

        foreach ($doc['paths'] ?? [] as $path => $methods) {
            foreach ($methods as $method => $operation) {
                if (! is_array($operation) || ! isset($operation['responses'])) {
                    continue;
                }

                $successResponse = $operation['responses']['200']
                    ?? $operation['responses']['201']
                    ?? $operation['responses']['202']
                    ?? null;

                $schema = $successResponse['content']['application/json']['schema'] ?? null;
                if (is_array($schema) && ($schema['type'] ?? null) === 'array') {
                    $this->fail(sprintf('Endpoint %s %s still emits empty array response schema.', strtoupper($method), $path));
                }
            }
        }
    }
}

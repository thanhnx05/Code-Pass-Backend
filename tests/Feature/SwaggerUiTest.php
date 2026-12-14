<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SwaggerUiTest extends TestCase
{
    public function test_swagger_page_returns_html_and_is_not_wrapped_by_transform_response(): void
    {
        $response = $this->get('/swagger');

        $response->assertStatus(200);
        $contentType = (string) $response->headers->get('Content-Type');
        $this->assertStringContainsString('text/html', $contentType);

        $content = $response->getContent();
        $this->assertIsString($content);
        $this->assertNull(json_decode($content, true));

        $response->assertSee('<!DOCTYPE html>', false)
            ->assertSee('swagger-ui-dist@5', false)
            ->assertSee('/docs/api.json', false)
            ->assertDontSee('"statusCode":', false)
            ->assertDontSee('id="quick-login-form"', false)
            ->assertDontSee('id="sidebar-tree"', false);
    }

    public function test_swagger_page_uses_standard_dark_mode_config_and_authorization_table(): void
    {
        $response = $this->get('/swagger');

        $response->assertStatus(200)
            ->assertSee('.swagger-ui .topbar', false)
            ->assertSee('display: none', false)
            ->assertSee('#1b1f23', false)
            ->assertSee("docExpansion: 'none'", false)
            ->assertSee('filter: true', false)
            ->assertSee('persistAuthorization: true', false)
            ->assertSee('displayRequestDuration: true', false)
            ->assertSee('Phân quyền (Authorization)', false)
            ->assertSee('Xác thực (Authentication)', false)
            ->assertSee('2. Common - ...', false)
            ->assertSee('3. Student - ...', false)
            ->assertSee('4. Lecturer - ...', false)
            ->assertSee('5. Admin - ...', false)
            ->assertSee('admin@codepass.vn', false)
            ->assertSee('nguyenvanan@codepass.vn', false)
            ->assertSee('nam.lh@codepass.vn', false);
    }

    public function test_swagger_page_defines_all_thirteen_role_module_tags(): void
    {
        $response = $this->get('/swagger');

        $response->assertStatus(200)
            ->assertSee("'1. Auth'", false)
            ->assertSee("'2. Common - Account'", false)
            ->assertSee("'2. Common - Upload'", false)
            ->assertSee("'2. Common - Judge0'", false)
            ->assertSee("'3. Student - Courses'", false)
            ->assertSee("'3. Student - Assignments'", false)
            ->assertSee("'3. Student - Submissions'", false)
            ->assertSee("'4. Lecturer - Courses'", false)
            ->assertSee("'4. Lecturer - Assignments'", false)
            ->assertSee("'4. Lecturer - Test Cases'", false)
            ->assertSee("'5. Admin - Users'", false)
            ->assertSee("'5. Admin - Stats'", false)
            ->assertSee("'5. Admin - Judge0 System'", false);
    }

    public function test_docs_api_json_returns_valid_openapi_spec(): void
    {
        Gate::define('viewApiDocs', fn ($user = null) => true);

        $response = $this->getJson('/docs/api.json');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'openapi',
                'info' => ['title', 'version'],
                'paths',
            ])
            ->assertJsonMissingPath('statusCode');

        $json = $response->json();
        $this->assertIsArray($json);
        $this->assertStringStartsWith('3.', (string) ($json['openapi'] ?? ''));

        $paths = $json['paths'] ?? [];
        $this->assertArrayHasKey('/auth/register', $paths);
        $this->assertArrayHasKey('/auth/login', $paths);
        $this->assertArrayHasKey('/auth/me', $paths);
        $this->assertArrayHasKey('/courses', $paths);
        $this->assertArrayHasKey('/assignments', $paths);
        $this->assertArrayHasKey('/admin/users', $paths);
        $this->assertArrayHasKey('/admin/judge0/monitor', $paths);
    }
}

<?php

namespace Tests\Feature;

use App\Support\ExpiredSessionResponse;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ExpiredSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_expired_session_on_page_redirects_to_login_with_message(): void
    {
        if (! Route::has('login')) {
            $this->markTestSkipped('Projeto sem rota de login nomeada.');
        }
        Route::middleware('web')->post('/__test-expired-session', fn () => abort(419));

        $this->post('/__test-expired-session')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', ExpiredSessionResponse::MESSAGE);
    }

    public function test_expired_session_on_ajax_keeps_419(): void
    {
        Route::middleware('web')->post('/__test-expired-session-json', fn () => abort(419));

        $this->postJson('/__test-expired-session-json')->assertStatus(419);
    }

    public function test_guest_pages_are_not_cached_by_the_browser(): void
    {
        Route::middleware('web')->get('/__test-guest-page', fn () => response('<html><body>login</body></html>'));

        $page = $this->get('/__test-guest-page')->assertOk();
        $this->assertStringContainsString('no-store', (string) $page->headers->get('Cache-Control'));
    }
}

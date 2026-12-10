<?php

namespace Tests\Feature;

use Tests\TestCase;

class ToastFlowTest extends TestCase
{
    public function test_auth_layout_exposes_one_shared_accessible_toast_region(): void
    {
        $response = $this->get('/login');

        $response
            ->assertOk()
            ->assertSee('data-dis-toast-root', false)
            ->assertSee('role="region"', false)
            ->assertSee('aria-label="การแจ้งเตือน"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('aria-atomic="true"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'data-dis-toast-root'));
    }

    public function test_session_toast_is_exposed_to_the_shared_renderer_without_inline_markup(): void
    {
        $response = $this->withSession([
            'dis_toast' => [
                'type' => 'error',
                'message' => 'บันทึกไม่สำเร็จ กรุณาตรวจสอบข้อมูล',
            ],
        ])->get('/login');

        $response
            ->assertOk()
            ->assertSee('data-dis-session-toast', false)
            ->assertSee('data-toast-type="error"', false)
            ->assertSee('data-toast-message="บันทึกไม่สำเร็จ กรุณาตรวจสอบข้อมูล"', false)
            ->assertDontSee('dis-toast--error', false);
    }
}

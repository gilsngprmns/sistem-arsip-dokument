<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccessibilityFoundationTest extends TestCase
{
    public function test_guest_pages_include_the_global_skip_navigation_link(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('href="#main-content"', false);
        $response->assertSee('Lewati ke konten utama');
    }
}

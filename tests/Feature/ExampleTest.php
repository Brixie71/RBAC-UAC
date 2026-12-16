<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Guests are sent to the login screen from the protected home page.
     */
    public function test_guests_are_redirected_to_login_from_home(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }
}

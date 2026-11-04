<?php

namespace Tests\Feature;

use Tests\TestCase;

class CanonicalHostTest extends TestCase
{
    public function test_it_redirects_a_foreign_host_to_the_app_url(): void
    {
        $expected = rtrim((string) config('app.url'), '/').'/dang-nhap';

        $this->get('http://localhost/dang-nhap')
            ->assertRedirect($expected);
    }

    public function test_it_keeps_the_query_string_when_redirecting(): void
    {
        $expected = rtrim((string) config('app.url'), '/').'/tim-kiem?q=macbook';

        $this->get('http://localhost/tim-kiem?q=macbook')
            ->assertRedirect($expected);
    }
}

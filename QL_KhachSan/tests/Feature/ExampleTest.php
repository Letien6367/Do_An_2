<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('NguoiDung/TrangChu')
                ->where('appName', config('app.name')));
    }

    public function test_home_page_reads_the_name_from_laravel_configuration(): void
    {
        config(['app.name' => 'Khách sạn kiểm thử']);

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->component('NguoiDung/TrangChu')
                ->where('appName', 'Khách sạn kiểm thử'));
    }
}

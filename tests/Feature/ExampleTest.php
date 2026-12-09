<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menggantikan ExampleTest bawaan agar memakai database tes
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_beranda_bisa_dibuka(): void
    {
        $this->get('/')->assertOk();
    }
}

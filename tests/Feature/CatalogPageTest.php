<?php

namespace Tests\Feature;

use App\Support\Tenant;

class CatalogPageTest extends SchoolTestCase
{
    public function test_catalog_page_exists_and_is_in_the_menu(): void
    {
        Tenant::set(null);
        $this->get(route('catalog'))->assertOk()->assertSee('<h1 class="fw-bold">Catalog</h1>', false);
        $this->get('/')->assertSee(route('catalog'));
    }
}

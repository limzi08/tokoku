<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesShopData;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase, MakesShopData;

    public function test_catalog_query_count_does_not_grow_with_products(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->makeProduct();
        }

        DB::enableQueryLog();
        $this->get(route('catalog.index'))->assertOk();

        // Dengan N+1 jumlahnya 12+; dengan eager loading hanya beberapa query
        $this->assertLessThan(10, count(DB::getQueryLog()));
    }
}
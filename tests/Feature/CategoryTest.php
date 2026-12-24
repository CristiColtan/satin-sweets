<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    // migrările folosesc SQL specific PostgreSQL, iar RefreshDatabase golește baza
    protected function beforeRefreshingDatabase()
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql' || !str_contains($connection->getDatabaseName(), 'test')) {
            $this->markTestSkipped('Necesită o bază PostgreSQL separată, cu „test” în nume.');
        }
    }

    public function test_categories_count_only_published_products_and_price_sort_uses_discount(): void
    {
        $parent = Category::forceCreate(['name' => 'Buchet']);
        $mama = Category::forceCreate(['name' => 'Pentru Mama', 'parent_id' => $parent->id]);
        Category::forceCreate(['name' => 'Zi de naștere', 'parent_id' => $parent->id]);

        foreach ([['a', 100, null, true], ['b', 200, 50, true], ['c', 75, null, true], ['d', 10, null, false]] as [$slug, $price, $discounted, $published]) {
            Product::forceCreate(['title' => $slug, 'slug' => $slug, 'price' => $price, 'discounted_price' => $discounted, 'published' => $published])
                ->categories()->attach($mama);
        }

        $this->getJson("/api/categories/children/{$parent->id}")->assertOk()
            ->assertJsonPath('0.name', 'Pentru Mama')->assertJsonPath('0.products_count', 3)
            ->assertJsonPath('1.products_count', 0);

        $slugs = fn($direction, $page = 1) => array_column(
            $this->getJson("/api/products?category_id={$mama->id}&sort_field=final_price&sort_direction=$direction&per_page=2&page=$page")
                ->assertOk()->assertJsonPath('total', 3)->json('data'),
            'slug'
        );
        $this->assertSame(['b', 'c'], $slugs('asc'));
        $this->assertSame(['a'], $slugs('asc', 2));
        $this->assertSame(['a', 'c'], $slugs('desc'));
    }
}

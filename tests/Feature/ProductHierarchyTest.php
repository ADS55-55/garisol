<?php

namespace Tests\Feature;

use App\Livewire\Control\Masters\ProductHierarchyPage;
use App\Models\Category;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnitOfMeasureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductHierarchyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(AdminSeeder::class);
        $this->seed(UnitOfMeasureSeeder::class);
    }

    public function test_masters_open_as_pages_and_products_follow_the_hierarchy(): void
    {
        $admin = User::query()->where('email', 'admin@garrisol.in')->firstOrFail();
        $unit = UnitOfMeasure::query()->where('code', 'KG')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('control.masters'))
            ->assertOk()
            ->assertSee('Product Masters')
            ->assertSee('Categories, subcategories and products.')
            ->assertDontSee('gr-drawer');

        $this->actingAs($admin)
            ->get(route('control.masters.products'))
            ->assertOk()
            ->assertSee('Category → subcategory → product')
            ->assertSee('Subcategories');

        $this->actingAs($admin)
            ->get(route('control.masters.show', 'chemgroups'))
            ->assertOk()
            ->assertSee('Chemical Groups')
            ->assertSee('Back')
            ->assertDontSee('gr-drawer');

        Livewire::actingAs($admin)
            ->test(ProductHierarchyPage::class)
            ->set('categoryForm.name', 'Solvents')
            ->set('categoryForm.code_prefix', 'sol')
            ->call('saveCategory')
            ->assertHasNoErrors();

        $category = Category::query()->where('name', 'Solvents')->firstOrFail();
        $this->assertSame('SOL', $category->code_prefix);
        $this->assertNull($category->parent_id);

        Livewire::actingAs($admin)
            ->test(ProductHierarchyPage::class)
            ->set('tab', 'subcategories')
            ->set('subcategoryForm.parent_id', (string) $category->id)
            ->set('subcategoryForm.name', 'Mineral spirits')
            ->set('subcategoryForm.hsn_code', '27101290')
            ->set('subcategoryForm.gst_rate_pct', '18')
            ->set('subcategoryForm.uom_id', (string) $unit->id)
            ->call('saveSubcategory')
            ->assertHasNoErrors();

        $subcategory = Category::query()->where('name', 'Mineral spirits')->firstOrFail();
        $this->assertSame($category->id, $subcategory->parent_id);
        $this->assertSame('27101290', $subcategory->hsn_code);
        $this->assertSame($unit->id, $subcategory->default_uom_id);
        $this->assertNull($subcategory->pack_sizes);

        Livewire::actingAs($admin)
            ->test(ProductHierarchyPage::class)
            ->call('openProductForm')
            ->set('productForm.category_id', (string) $category->id)
            ->set('productForm.sub_category_id', (string) $subcategory->id)
            ->call('togglePreset', '20 kg', 20, 'KG')
            ->set('productForm.name', 'Mineral spirits 20 kg')
            ->set('productForm.standard_price', '180')
            ->set('productForm.floor_price', '150')
            ->set('productForm.reorder_level', '25')
            ->set('productForm.shelf_life_days', '365')
            ->set('productForm.hazard_class', 'FLAMMABLE')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $product = Product::query()->where('name', 'Mineral spirits 20 kg')->firstOrFail();
        $this->assertSame('SOL-0001', $product->item_code);
        $this->assertSame($category->id, $product->category_id);
        $this->assertSame($subcategory->id, $product->sub_category_id);
        $this->assertSame('27101290', $product->hsn_code);
        $this->assertSame('KG', $product->uom);
        $this->assertSame('150.00', $product->floor_price);
        $this->assertSame(365, $product->shelf_life_days);
        $this->assertSame('FLAMMABLE', $product->hazard_class->value);
        $this->assertSame('20 kg', $product->packSizes()->value('label'));
    }
}

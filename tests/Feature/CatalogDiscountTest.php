<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CatalogDiscountTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_manages_a_discount_without_removing_the_catalog_item(): void
    {
        $this->actingAs(User::factory()->create());
        $serviceData = ['name' => 'Potong rambut', 'current_price' => '18000'];
        $this->post(route('owner.services.store'), $serviceData + ['discount_percent' => '10'])
            ->assertRedirect(route('owner.services.index'));
        $service = Service::where('name', 'Potong rambut')->sole();
        $this->get(route('owner.services.index'), ['Sec-Fetch-Dest' => 'iframe'])
            ->assertOk()->assertSee('Rp16.200')->assertSee('Diskon 10,00% dari Rp18.000');
        $this->get(route('owner.services.edit', $service))
            ->assertOk()->assertSee('Diskon (%)')->assertSee('Hapus diskon');

        $this->put(route('owner.services.update', $service), $serviceData + ['discount_percent' => '12.50'])
            ->assertRedirect(route('owner.services.index'));
        $this->put(route('owner.services.update', $service), $serviceData)
            ->assertRedirect(route('owner.services.index'));
        $this->assertSame('12.50', $service->refresh()->discount_percent);
        $this->assertSame('15750', $service->effectivePrice());
        $this->getJson(route('services.active'))->assertJsonPath('data.0.current_price', '18000');
        $this->put(route('owner.services.update', $service), $serviceData + ['discount_percent' => ''])
            ->assertRedirect(route('owner.services.index'));
        $this->assertNull($service->refresh()->discount_percent);
        $this->assertSame('18000', $service->effectivePrice());

        $productData = ['name' => 'Hair Tonic', 'sale_price' => '10005'];
        $this->post(route('owner.products.store'), $productData + ['discount_percent' => '10'])
            ->assertRedirect(route('owner.products.index'));
        $product = Product::where('name', 'Hair Tonic')->sole();
        $this->get(route('owner.products.index'), ['Sec-Fetch-Dest' => 'iframe'])
            ->assertOk()->assertSee('Rp9.004')->assertSee('Diskon 10,00% dari Rp10.005');
        $this->get(route('owner.products.edit', $product))->assertOk()->assertSee('Hapus diskon');
        $this->patch(route('owner.products.archive', $product))->assertRedirect(route('owner.products.index'));
        $this->patch(route('owner.products.restore', $product))->assertRedirect(route('owner.products.index'));
        $this->assertSame('9004', $product->refresh()->effectivePrice());
        $this->put(route('owner.products.update', $product), $productData + ['discount_percent' => '20'])
            ->assertRedirect(route('owner.products.index'));
        $this->assertSame('8004', $product->refresh()->effectivePrice());
        $this->put(route('owner.products.update', $product), $productData + ['discount_percent' => null])
            ->assertRedirect(route('owner.products.index'));
        $this->assertNull($product->refresh()->discount_percent);
        $this->assertSame('10005', $product->effectivePrice());
    }

    public function test_discount_validation_preserves_positive_prices_and_owner_access(): void
    {
        $this->post(route('barber.session.store'), ['name' => 'Kapster Uji'])->assertRedirect(route('barber.dashboard'));
        $this->post(route('owner.services.store'), ['name' => 'Ditolak', 'current_price' => '18000', 'discount_percent' => '10'])
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['disabled_at' => now()]));
        $this->post(route('owner.products.store'), ['name' => 'Ditolak', 'sale_price' => '18000', 'discount_percent' => '10'])
            ->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());

        foreach (['0', '-1', '100', '10.001', '1e1', ['10']] as $invalid) {
            $this->postJson(route('owner.services.store'), ['name' => 'Ditolak', 'current_price' => '18000', 'discount_percent' => $invalid])
                ->assertUnprocessable()->assertJsonValidationErrors('discount_percent');
        }
        $this->postJson(route('owner.services.store'), ['name' => 'Ditolak', 'current_price' => '1', 'discount_percent' => '50'])
            ->assertUnprocessable()->assertJsonValidationErrors('discount_percent');
        $this->postJson(route('owner.products.store'), ['name' => 'Ditolak', 'discount_percent' => '10'])
            ->assertUnprocessable()->assertJsonValidationErrors('discount_percent');
        $this->assertDatabaseMissing('services', ['name' => 'Ditolak']);
        $this->assertDatabaseMissing('products', ['name' => 'Ditolak']);

        $service = Service::factory()->create(['current_price' => '999999999999999', 'discount_percent' => '0.01']);
        $this->assertSame('999899999999999', $service->refresh()->effectivePrice());
        $service->update(['current_price' => '100', 'discount_percent' => '50']);
        $this->putJson(route('owner.services.update', $service), ['name' => $service->name, 'current_price' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('discount_percent');
        $this->assertSame('100', $service->refresh()->current_price);

        $product = Product::create(['name' => 'Hair Tonic', 'sale_price' => '15000', 'discount_percent' => '15']);
        $this->put(route('owner.products.update', $product), ['name' => $product->name, 'sale_price' => ''])
            ->assertRedirect(route('owner.products.index'));
        $this->assertNull($product->refresh()->discount_percent);
        $this->assertNull($product->sale_price);
    }

    public function test_database_rejects_discount_without_a_valid_final_price(): void
    {
        $product = Product::create(['name' => 'Hair Tonic', 'sale_price' => '1']);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('products_discount_valid');
        $product->update(['discount_percent' => '50']);
    }
}

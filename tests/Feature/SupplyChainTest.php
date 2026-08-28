<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplyChainTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles & permissions
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        // Find or create admin role
        $adminRole = Role::where('slug', 'admin')->first();

        // Create admin user
        $this->adminUser = User::factory()->create([
            'role' => 'Admin',
            'role_id' => $adminRole->id,
        ]);
    }

    public function test_admin_can_access_suppliers_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/suppliers');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Supplier');
    }

    public function test_admin_can_store_supplier(): void
    {
        $supplierData = [
            'name' => 'Supplier Test',
            'contact_person' => 'John Doe',
            'phone' => '08123456789',
            'email' => 'supplier@test.com',
            'address' => 'Jl. Test No. 123',
            'notes' => 'Catatan test supplier',
        ];

        $response = $this->actingAs($this->adminUser)
            ->post('/suppliers', $supplierData);

        $response->assertRedirect('/suppliers');
        $this->assertDatabaseHas('suppliers', [
            'name' => 'Supplier Test',
            'email' => 'supplier@test.com',
        ]);
    }

    public function test_admin_can_access_purchase_orders_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/purchase-orders');
        $response->assertStatus(200);
        $response->assertSee('Daftar Purchase Order');
    }

    public function test_admin_can_access_purchase_orders_create(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/purchase-orders/create');
        $response->assertStatus(200);
        $response->assertSee('Buat Purchase Order Baru');
    }

    public function test_admin_can_store_purchase_order(): void
    {
        $supplier = Supplier::create([
            'name' => 'Supplier PO Test',
            'status' => 'aktif',
        ]);

        $category = \App\Models\Category::create([
            'name' => 'Category Test',
            'slug' => 'category-test',
        ]);

        $product = Product::create([
            'name' => 'Product PO Test',
            'type' => 'product',
            'category_id' => $category->id,
            'purchase_price' => 15000,
            'price' => 20000,
            'stock' => 10,
            'sku' => 'PRD-TEST-001',
        ]);

        $poData = [
            'supplier_id' => $supplier->id,
            'order_date' => '2026-08-03',
            'expected_date' => '2026-08-05',
            'notes' => 'Catatan PO',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 10,
                    'unit_price' => 15000,
                ]
            ]
        ];

        $response = $this->actingAs($this->adminUser)
            ->post('/purchase-orders', $poData);

        $response->assertRedirect('/purchase-orders');
        $this->assertDatabaseHas('purchase_orders', [
            'supplier_id' => $supplier->id,
            'status' => 'draft',
            'total' => 150000,
        ]);
    }
}

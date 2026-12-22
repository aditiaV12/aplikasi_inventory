<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class StockMonitoringTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([['search' => 'kopi'], ['Kopi Arabika']], 'nama')]
    #[TestWith([['search' => 'krt-3'], ['Kertas']], 'SKU')]
    #[TestWith([['search' => '8991234567890'], ['Kopi Arabika']], 'barcode')]
    #[TestWith([['search' => '%'], ['Mouse 50%']], 'karakter persen')]
    #[TestWith([['search' => '_'], ['Mouse 50%']], 'garis bawah')]
    #[TestWith([['filter' => 'low_stock'], ['Kopi Arabika']], 'stok rendah')]
    public function test_products_can_be_searched(array $query, array $expectedNames): void
    {
        $category = $this->createCategory();
        $this->createProduct($category, 'KOP-1', 'Kopi Arabika', 2, 5, ['barcode' => '8991234567890']);
        $this->createProduct($category, 'MOU_2', 'Mouse 50%', 9, 5);
        $this->createProduct($category, 'KRT-3', 'Kertas', 9, 5);

        $response = $this->actingAs($this->createUser())->get(route('products.index', $query));

        $this->assertSame($expectedNames, $response->viewData('products')->pluck('name')->all());
    }

    public function test_products_can_be_filtered_by_inactive_category_and_keyword(): void
    {
        $inactive = $this->createCategory('Lama', false);
        $this->createProduct($inactive, 'A', 'Mouse', 9, 5);
        $this->createProduct($inactive, 'B', 'Kabel', 9, 5);
        $this->createProduct($this->createCategory(), 'C', 'Mouse Pad', 9, 5);

        $response = $this->actingAs($this->createUser())
            ->get(route('products.index', ['category_id' => $inactive->id, 'search' => 'mouse']))
            ->assertSee('Lama (nonaktif)');

        $this->assertSame(['Mouse'], $response->viewData('products')->pluck('name')->all());
    }

    public function test_dashboard_shows_total_low_stock_beyond_the_five_listed(): void
    {
        $category = $this->createCategory();
        foreach (range(1, 7) as $number) {
            $this->createProduct($category, "L{$number}", "Barang {$number}", 5, 5);
        }
        $this->createProduct($category, 'OFF', 'Barang nonaktif', 0, 5, ['is_active' => false]);

        $this->actingAs($this->createUser())
            ->get(route('dashboard'))
            ->assertSeeText('7 items')
            ->assertViewHas('lowStockItems', fn ($items): bool => $items->count() === 5);
    }

    public function test_low_stock_notification_can_be_read_per_user_and_returns_when_stock_changes(): void
    {
        $product = $this->createProduct($this->createCategory(), 'KOP-1', 'Kopi', 2, 5);
        $reader = $this->createUser();
        $otherUser = $this->createUser('petugas', 'lain@example.com');

        $response = $this->actingAs($reader)->get(route('notifications.index'))->assertSee('Stok Kopi menipis');
        $this->post(route('notifications.read'), ['key' => $response->viewData('items')->first()['key']]);

        $this->get(route('notifications.index'))->assertViewHas('unreadCount', 0);
        $this->actingAs($otherUser)->get(route('notifications.index'))->assertViewHas('unreadCount', 1);

        $this->actingAs($reader)->post(route('transactions.store'), [
            'type' => 'out',
            'action_mode' => 'post',
            'transaction_date' => '2026-12-22',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasNoErrors();

        $this->get(route('notifications.index'))
            ->assertViewHas('unreadCount', 2)
            ->assertSee('Tersisa 1 dari minimum 5 pcs')
            ->assertSee('Barang keluar tercatat');

        $this->post(route('notifications.read'));
        $this->get(route('notifications.index'))->assertViewHas('unreadCount', 0);
    }

    public function test_disabling_low_stock_notifications_keeps_the_dashboard_alert(): void
    {
        $this->createProduct($this->createCategory(), 'KOP-1', 'Kopi', 2, 5);

        $this->actingAs($this->createUser('admin'))
            ->put(route('settings.notifications.update'), ['notify_stock_movement' => '1'])
            ->assertRedirect();

        $this->get(route('notifications.index'))->assertViewHas('totalCount', 0);
        $this->get(route('dashboard'))->assertViewHas('lowStockTotal', 1);
    }

    private function createUser(string $role = 'petugas', string $email = 'rina@example.com'): User
    {
        return User::create(['name' => 'Rina Putri', 'email' => $email, 'password' => 'password', 'role' => $role, 'is_active' => true]);
    }

    private function createCategory(string $name = 'Konsumsi', bool $isActive = true): Category
    {
        return Category::create(['name' => $name, 'is_active' => $isActive]);
    }

    private function createProduct(Category $category, string $sku, string $name, float $stock, float $minStock, array $attributes = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $category->id,
            'sku' => $sku,
            'name' => $name,
            'unit' => 'pcs',
            'stock' => $stock,
            'min_stock' => $minStock,
            'is_active' => true,
        ], $attributes));
    }
}

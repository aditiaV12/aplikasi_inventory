<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_cannot_open_or_change_settings(): void
    {
        $this->actingAs($this->createUser('petugas'));

        $this->get(route('settings.index'))->assertForbidden();
        $this->put(route('settings.general.update'), $this->payload())->assertForbidden();
        $this->put(route('settings.notifications.update'))->assertForbidden();

        $this->assertDatabaseCount('settings', 0);
        $this->get(route('dashboard'))->assertDontSee(route('settings.index'));
    }

    public function test_admin_changes_apply_to_other_pages(): void
    {
        $this->actingAs($this->createUser('admin'));
        $this->get(route('products.index'))->assertSee('WIB')->assertSee('Gudang Utama');

        $this->put(route('settings.general.update'), $this->payload())
            ->assertRedirect(route('settings.index'))
            ->assertSessionHasNoErrors();

        $this->get(route('products.index'))
            ->assertSee('WITA')
            ->assertSee('Gudang Bandung')
            ->assertSee('Rp 0,00')
            ->assertSee("field('unit').value = \"box\"", false)
            ->assertSee("field('min_stock').value = \"7.5\"", false);
    }

    public function test_invalid_settings_are_rejected_with_messages(): void
    {
        $this->actingAs($this->createUser('admin'))
            ->put(route('settings.general.update'), $this->payload([
                'warehouse_name' => '',
                'timezone' => 'UTC',
                'price_decimals' => '5',
                'default_min_stock' => '-1',
            ]))
            ->assertSessionHasErrors([
                'warehouse_name' => 'Nama gudang wajib diisi.',
                'timezone' => 'Pilih zona waktu yang tersedia.',
                'price_decimals' => 'Pilih format mata uang yang tersedia.',
                'default_min_stock' => 'Stok minimum bawaan harus berupa angka 0 atau lebih.',
            ]);

        $this->assertDatabaseCount('settings', 0);
    }

    private function createUser(string $role): User
    {
        return User::create(['name' => 'Andi Pratama', 'email' => 'andi@example.com', 'password' => 'password', 'role' => $role, 'is_active' => true]);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'warehouse_name' => 'Gudang Bandung',
            'timezone' => 'Asia/Makassar',
            'price_decimals' => '2',
            'default_unit' => 'box',
            'default_min_stock' => '7.5',
        ], $overrides);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Partner;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PartnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('partners.index'))->assertRedirect(route('login'));
    }

    public function test_partner_can_be_created_and_listed(): void
    {
        $this->actingAs($this->createUser())
            ->post(route('partners.store'), $this->payload())
            ->assertRedirect(route('partners.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('partners', ['code' => 'SUP-001', 'name' => 'PT Maju', 'type' => 'supplier', 'is_active' => true]);
        $this->get(route('partners.index'))->assertOk()->assertSee('PT Maju');
    }

    public function test_partner_can_be_updated_and_keeps_active_filter(): void
    {
        $partner = Partner::create($this->payload());
        $filteredUrl = route('partners.index', ['type' => 'supplier']);

        $this->actingAs($this->createUser())
            ->from($filteredUrl)
            ->put(route('partners.update', $partner), $this->payload(['name' => 'PT Baru', 'type' => 'both', 'is_active' => '0']))
            ->assertRedirect($filteredUrl);

        $this->assertDatabaseHas('partners', ['id' => $partner->id, 'name' => 'PT Baru', 'type' => 'both', 'is_active' => false]);
    }

    public function test_partner_without_transactions_can_be_deleted(): void
    {
        $partner = Partner::create($this->payload());

        $this->actingAs($this->createUser())
            ->delete(route('partners.destroy', $partner))
            ->assertSessionHas('success');

        $this->assertModelMissing($partner);
    }

    public function test_partner_with_transactions_cannot_be_deleted(): void
    {
        $partner = Partner::create($this->payload());
        $product = Product::create([
            'category_id' => Category::create(['name' => 'Konsumsi'])->id,
            'sku' => 'KOP-1',
            'name' => 'Kopi',
            'unit' => 'pcs',
        ]);

        $this->actingAs($this->createUser())
            ->post(route('transactions.store'), [
                'type' => 'in',
                'action_mode' => 'post',
                'transaction_date' => '2026-12-22',
                'partner_id' => $partner->id,
                'items' => [['product_id' => $product->id, 'quantity' => 3, 'unit_cost' => 1000]],
            ])
            ->assertSessionHasNoErrors();

        $this->delete(route('partners.destroy', $partner))->assertSessionHas('error');

        $this->assertModelExists($partner);
    }

    public function test_invalid_partner_is_rejected_with_messages(): void
    {
        Partner::create($this->payload());

        $this->actingAs($this->createUser())
            ->post(route('partners.store'), $this->payload(['name' => '', 'type' => 'lainnya', 'phone' => 'abc']))
            ->assertSessionHasErrorsIn('partner', [
                'code' => 'Kode mitra sudah digunakan mitra lain.',
                'name' => 'Nama mitra wajib diisi.',
                'type' => 'Pilih jenis mitra yang tersedia.',
                'phone' => 'Nomor telepon hanya boleh berisi angka, spasi, dan tanda + - ( ) .',
            ]);

        $this->assertDatabaseCount('partners', 1);
    }

    #[TestWith([['type' => 'supplier'], ['Alfa', 'Gama 100%']], 'supplier termasuk both')]
    #[TestWith([['type' => 'recipient'], ['Beta', 'Gama 100%']], 'pelanggan termasuk both')]
    #[TestWith([['status' => 'inactive'], ['Beta']], 'status nonaktif')]
    #[TestWith([['search' => 'bET'], ['Beta']], 'nama tanpa peka huruf besar')]
    #[TestWith([['search' => '%'], ['Gama 100%']], 'karakter persen dicari apa adanya')]
    public function test_partners_can_be_filtered(array $query, array $expectedNames): void
    {
        Partner::create($this->payload(['code' => 'A', 'name' => 'Alfa']));
        Partner::create($this->payload(['code' => 'B', 'name' => 'Beta', 'type' => 'recipient', 'is_active' => false]));
        Partner::create($this->payload(['code' => 'C', 'name' => 'Gama 100%', 'type' => 'both']));

        $response = $this->actingAs($this->createUser())->get(route('partners.index', $query));

        $this->assertSame($expectedNames, $response->viewData('partners')->pluck('name')->all());
    }

    private function createUser(): User
    {
        return User::create(['name' => 'Rina Putri', 'email' => 'rina@example.com', 'password' => 'password', 'role' => 'petugas', 'is_active' => true]);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'SUP-001',
            'name' => 'PT Maju',
            'type' => 'supplier',
            'phone' => '+62 812-3456',
            'address' => 'Bandung',
            'is_active' => '1',
        ], $overrides);
    }
}

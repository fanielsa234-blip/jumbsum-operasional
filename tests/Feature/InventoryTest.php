<?php

namespace Tests\Feature;

use App\Models\Borrowing;
use App\Models\BorrowingDetail;
use App\Models\Employee;
use App\Models\Event;
use App\Models\InventoryItem;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_karyawan_cannot_access_inventory_management(): void
    {
        $this->seed(UserSeeder::class);
        $karyawan = User::where('role', 'karyawan')->firstOrFail();

        $item = InventoryItem::create([
            'item_name' => 'Kukusan Dimsum',
            'stock' => 10,
            'condition' => 'baik',
        ]);

        $this->get(route('inventory.index'))->assertRedirect(route('login'));

        $this->actingAs($karyawan)->get(route('inventory.index'))->assertForbidden();
        $this->actingAs($karyawan)->get(route('inventory.create'))->assertForbidden();
        $this->actingAs($karyawan)->post(route('inventory.store'), [])->assertForbidden();
        $this->actingAs($karyawan)->get(route('inventory.stock', $item))->assertForbidden();
        $this->actingAs($karyawan)->post(route('inventory.add-stock', $item), ['amount' => 1])->assertForbidden();
        $this->actingAs($karyawan)->post(route('inventory.reduce-stock', $item), ['amount' => 1])->assertForbidden();
    }

    public function test_owner_and_admin_can_crud_inventory_and_adjust_stock(): void
    {
        $this->seed(UserSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        // Owner creates item
        $this->actingAs($owner)
            ->get(route('inventory.create'))
            ->assertOk()
            ->assertSee('Tambah Data Barang');

        $this->actingAs($owner)
            ->post(route('inventory.store'), [
                'item_name' => 'Kukusan Dimsum 30cm',
                'description' => 'Kukusan bambu 4 tingkat',
                'stock' => 20,
                'condition' => 'baik',
            ])
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHas('success');

        $item = InventoryItem::where('item_name', 'Kukusan Dimsum 30cm')->firstOrFail();

        // Index & dashboard show accurate stock
        $this->actingAs($owner)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Kukusan Dimsum 30cm')
            ->assertSee('1 Jenis')
            ->assertSee('20 Unit');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('20 Unit');

        // Admin views stock form, adds 10, reduces 5
        $this->actingAs($admin)
            ->get(route('inventory.stock', $item))
            ->assertOk()
            ->assertSee('Atur Stok: Kukusan Dimsum 30cm');

        $this->actingAs($admin)
            ->post(route('inventory.add-stock', $item), ['amount' => 10])
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHas('success');

        $item->refresh();
        $this->assertSame(30, $item->stock);

        $this->actingAs($admin)
            ->post(route('inventory.reduce-stock', $item), ['amount' => 5])
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHas('success');

        $item->refresh();
        $this->assertSame(25, $item->stock);

        // Cannot reduce more than available stock (prevent negative stock)
        $this->actingAs($admin)
            ->from(route('inventory.stock', $item))
            ->post(route('inventory.reduce-stock', $item), ['amount' => 26])
            ->assertRedirect(route('inventory.stock', $item))
            ->assertSessionHasErrors(['amount']);

        $item->refresh();
        $this->assertSame(25, $item->stock);

        // Admin updates item condition and searches
        $this->actingAs($admin)
            ->put(route('inventory.update', $item), [
                'item_name' => 'Kukusan Dimsum Bambu',
                'description' => 'Perlu pengecekan tutup',
                'stock' => 25,
                'condition' => 'perlu_perbaikan',
            ])
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('inventory.index', ['q' => 'Bambu', 'condition' => 'perlu_perbaikan']))
            ->assertOk()
            ->assertSee('Kukusan Dimsum Bambu')
            ->assertSee('Perlu Perbaikan');

        // Owner deletes unreferenced item
        $this->actingAs($owner)
            ->delete(route('inventory.destroy', $item))
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('inventory_items', ['id' => $item->id]);
    }

    public function test_inventory_validation_enforces_srs_rules(): void
    {
        $this->seed(UserSeeder::class);
        $owner = User::where('role', 'owner')->firstOrFail();

        $this->actingAs($owner)
            ->from(route('inventory.create'))
            ->post(route('inventory.store'), [
                'item_name' => 'Kompor@Gas#1!',
                'description' => str_repeat('x', 256),
                'stock' => -1,
                'condition' => 'tidak-valid',
            ])
            ->assertRedirect(route('inventory.create'))
            ->assertSessionHasErrors(['item_name', 'description', 'stock', 'condition']);

        $item = InventoryItem::create([
            'item_name' => 'Capitan Stainless',
            'stock' => 5,
            'condition' => 'baik',
        ]);

        $this->actingAs($owner)
            ->from(route('inventory.stock', $item))
            ->post(route('inventory.add-stock', $item), ['amount' => 0])
            ->assertRedirect(route('inventory.stock', $item))
            ->assertSessionHasErrors(['amount']);
    }

    public function test_inventory_item_used_in_borrowing_cannot_be_deleted(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $employee = Employee::firstOrFail();

        $event = Event::create([
            'event_name' => 'Bazar Dago',
            'event_date' => '2026-12-20',
            'location' => 'Dago',
            'status' => 'terjadwal',
        ]);

        $item = InventoryItem::create([
            'item_name' => 'Kompor Portable',
            'stock' => 4,
            'condition' => 'baik',
        ]);

        $borrowing = Borrowing::create([
            'event_id' => $event->id,
            'employee_id' => $employee->id,
            'borrowing_date' => '2026-12-20',
            'status' => 'dipinjam',
        ]);

        BorrowingDetail::create([
            'borrowing_id' => $borrowing->id,
            'inventory_item_id' => $item->id,
            'quantity_borrowed' => 2,
        ]);

        $this->actingAs($admin)
            ->delete(route('inventory.destroy', $item))
            ->assertRedirect(route('inventory.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id]);
    }
}

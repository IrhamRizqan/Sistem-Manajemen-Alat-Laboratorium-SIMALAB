<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Models\Category;
use App\Models\Item;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowerLoanTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function createItem(int $stock = 5, string $code = 'LAB-001', string $name = 'Router'): Item
    {
        $category = Category::create([
            'name' => 'Kategori '.$code,
            'description' => 'Deskripsi',
        ]);

        return Item::create([
            'category_id' => $category->id,
            'code' => $code,
            'name' => $name,
            'location' => 'Lab A',
            'condition' => 'Baik',
            'stock' => $stock,
        ]);
    }

    private function createBorrower(string $identity = '10123001', string $type = 'Mahasiswa'): Borrower
    {
        return Borrower::create([
            'identity_number' => $identity,
            'name' => 'Peminjam '.$identity,
            'type' => $type,
            'department' => 'Informatika',
            'phone' => '08123456789',
            'email' => strtolower($identity).'@simalab.test',
        ]);
    }

    public function test_guests_are_redirected_from_borrowers_and_loans(): void
    {
        $this->get(route('borrowers.index'))->assertRedirect(route('login'));
        $this->get(route('loans.index'))->assertRedirect(route('login'));
    }

    public function test_borrower_crud_filter_and_delete_protection(): void
    {
        $this->actingUser();

        $this->post(route('borrowers.store'), [
            'identity_number' => '10123001',
            'name' => 'Ahmad Fauzan',
            'type' => 'Mahasiswa',
            'department' => 'Teknik Informatika',
            'phone' => '081234567890',
            'email' => 'ahmad@simalab.test',
        ])->assertRedirect(route('borrowers.index'))
            ->assertSessionHas('status');

        $borrower = Borrower::where('identity_number', '10123001')->firstOrFail();
        $this->createBorrower('NIP-002', 'Dosen');

        $this->get(route('borrowers.index', ['q' => 'Ahmad', 'type' => 'Mahasiswa']))
            ->assertOk()
            ->assertSee('Ahmad Fauzan')
            ->assertDontSee('NIP-002');

        $this->put(route('borrowers.update', $borrower), [
            'identity_number' => '10123001',
            'name' => 'Ahmad Fauzan Update',
            'type' => 'Staf',
            'department' => 'UPT Lab',
            'phone' => '081234567891',
            'email' => 'ahmad@simalab.test',
        ])->assertRedirect(route('borrowers.index'))
            ->assertSessionHas('status');

        $item = $this->createItem(5);
        $this->post(route('loans.store'), [
            'borrower_id' => $borrower->id,
            'item_id' => $item->id,
            'quantity' => 2,
            'loan_date' => '2026-11-29',
            'due_date' => '2026-12-06',
        ]);

        $this->get(route('borrowers.index'))
            ->assertOk()
            ->assertSee('1 aktif');

        $this->delete(route('borrowers.destroy', $borrower))
            ->assertRedirect(route('borrowers.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('borrowers', ['id' => $borrower->id]);

        $unused = Borrower::where('identity_number', 'NIP-002')->firstOrFail();
        $this->delete(route('borrowers.destroy', $unused))
            ->assertRedirect(route('borrowers.index'))
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('borrowers', ['id' => $unused->id]);
    }

    public function test_loan_store_update_return_and_destroy_manage_stock_safely(): void
    {
        $user = $this->actingUser();
        $borrower = $this->createBorrower();
        $itemA = $this->createItem(5, 'LAB-A', 'Router A');
        $itemB = $this->createItem(3, 'LAB-B', 'Switch B');

        // Tolak jumlah pinjam yang melebihi stok
        $this->from(route('loans.create'))->post(route('loans.store'), [
            'borrower_id' => $borrower->id,
            'item_id' => $itemA->id,
            'quantity' => 6,
            'loan_date' => '2026-11-29',
            'due_date' => '2026-12-05',
        ])->assertRedirect(route('loans.create'))
            ->assertSessionHasErrors('quantity')
            ->assertSessionHas('error');

        $this->assertSame(5, $itemA->fresh()->stock);
        $this->assertDatabaseCount('loans', 0);

        // Simpan peminjaman yang valid
        $this->post(route('loans.store'), [
            'borrower_id' => $borrower->id,
            'item_id' => $itemA->id,
            'quantity' => 2,
            'loan_date' => '2026-11-29',
            'due_date' => '2026-12-05',
            'notes' => 'Praktikum Jaringan',
        ])->assertRedirect(route('loans.index'))
            ->assertSessionHas('status');

        $loan = Loan::firstOrFail();
        $this->assertSame(3, $itemA->fresh()->stock);
        $this->assertSame($user->id, $loan->user_id);
        $this->assertSame('Dipinjam', $loan->status);

        // Tambah jumlah pinjam pada barang yang sama (2 -> 4, stok 3 -> 1)
        $this->put(route('loans.update', $loan), [
            'borrower_id' => $borrower->id,
            'item_id' => $itemA->id,
            'quantity' => 4,
            'loan_date' => '2026-11-29',
            'due_date' => '2026-12-05',
        ])->assertRedirect(route('loans.index'))
            ->assertSessionHas('status');
        $this->assertSame(1, $itemA->fresh()->stock);

        // Tolak jumlah melebihi stok saat edit barang yang sama (maks tersedia = 1 + 4 = 5)
        $this->from(route('loans.edit', $loan))->put(route('loans.update', $loan), [
            'borrower_id' => $borrower->id,
            'item_id' => $itemA->id,
            'quantity' => 6,
            'loan_date' => '2026-11-29',
            'due_date' => '2026-12-05',
        ])->assertRedirect(route('loans.edit', $loan))
            ->assertSessionHasErrors('quantity');
        $this->assertSame(1, $itemA->fresh()->stock);

        // Kurangi jumlah pinjam pada barang yang sama (4 -> 1, stok 1 -> 4)
        $this->put(route('loans.update', $loan), [
            'borrower_id' => $borrower->id,
            'item_id' => $itemA->id,
            'quantity' => 1,
            'loan_date' => '2026-11-29',
            'due_date' => '2026-12-05',
        ])->assertRedirect(route('loans.index'));
        $this->assertSame(4, $itemA->fresh()->stock);

        // Ganti ke barang lain (kembalikan 1 ke itemA -> 5, kurangi 2 dari itemB -> 1)
        $this->put(route('loans.update', $loan), [
            'borrower_id' => $borrower->id,
            'item_id' => $itemB->id,
            'quantity' => 2,
            'loan_date' => '2026-11-29',
            'due_date' => '2026-12-05',
        ])->assertRedirect(route('loans.index'));
        $this->assertSame(5, $itemA->fresh()->stock);
        $this->assertSame(1, $itemB->fresh()->stock);

        // Kembalikan barang (stok itemB 1 -> 3)
        $this->patch(route('loans.return', $loan))
            ->assertRedirect(route('loans.index'))
            ->assertSessionHas('status');
        $loan->refresh();
        $this->assertSame('Dikembalikan', $loan->status);
        $this->assertNotNull($loan->return_date);
        $this->assertSame(3, $itemB->fresh()->stock);

        // Pengembalian ulang dan edit peminjaman yang sudah kembali ditolak
        $this->patch(route('loans.return', $loan))
            ->assertRedirect(route('loans.index'))
            ->assertSessionHas('error');
        $this->get(route('loans.edit', $loan))
            ->assertRedirect(route('loans.index'))
            ->assertSessionHas('error');
        $this->assertSame(3, $itemB->fresh()->stock);

        // Menghapus peminjaman yang sudah dikembalikan tidak mengubah stok
        $this->delete(route('loans.destroy', $loan))
            ->assertRedirect(route('loans.index'))
            ->assertSessionHas('status');
        $this->assertSame(3, $itemB->fresh()->stock);

        // Menghapus peminjaman aktif mengembalikan stok barang
        $this->post(route('loans.store'), [
            'borrower_id' => $borrower->id,
            'item_id' => $itemB->id,
            'quantity' => 2,
            'loan_date' => '2026-11-29',
            'due_date' => '2026-12-05',
        ]);
        $activeLoan = Loan::firstOrFail();
        $this->assertSame(1, $itemB->fresh()->stock);

        $this->delete(route('loans.destroy', $activeLoan))
            ->assertRedirect(route('loans.index'))
            ->assertSessionHas('status');
        $this->assertSame(3, $itemB->fresh()->stock);
    }

    public function test_dashboard_displays_borrower_and_active_loan_counts(): void
    {
        $this->actingUser();
        $borrower = $this->createBorrower();
        $item = $this->createItem(4);

        $this->post(route('loans.store'), [
            'borrower_id' => $borrower->id,
            'item_id' => $item->id,
            'quantity' => 1,
            'loan_date' => '2026-11-29',
            'due_date' => '2026-12-05',
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 orang')
            ->assertSee('1 transaksi')
            ->assertSee('Kelola Peminjaman')
            ->assertSee('Kelola Peminjam');
    }
}


<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\Item;
use App\Models\Loan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->get('q') ?? '');
        $status = $request->get('status') ?? '';

        $loans = Loan::with(['borrower', 'item', 'user'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('borrower', function ($borrowerQuery) use ($search) {
                        $borrowerQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('identity_number', 'like', "%{$search}%");
                    })
                        ->orWhereHas('item', function ($itemQuery) use ($search) {
                            $itemQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%");
                        })
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderByRaw("CASE WHEN status = 'Dipinjam' THEN 0 ELSE 1 END")
            ->orderByDesc('loan_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('loans.index', [
            'loans' => $loans,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('loans.create', [
            'borrowers' => Borrower::orderBy('name')->get(),
            'items' => Item::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLoan($request);
        $availableStock = null;

        DB::transaction(function () use ($validated, &$availableStock) {
            $item = Item::lockForUpdate()->findOrFail($validated['item_id']);

            if ($validated['quantity'] > $item->stock) {
                $availableStock = $item->stock;
                return;
            }

            $item->decrement('stock', $validated['quantity']);

            Loan::create([
                ...$validated,
                'user_id' => Auth::id(),
                'status' => 'Dipinjam',
            ]);
        });

        if ($availableStock !== null) {
            return back()
                ->withInput()
                ->withErrors(['quantity' => "Jumlah pinjam melebihi stok tersedia ({$availableStock} unit)"])
                ->with('error', "Stok barang tidak mencukupi (tersedia {$availableStock} unit)");
        }

        return redirect()->route('loans.index')->with('status', 'Peminjaman berhasil dicatat');
    }

    public function edit(Loan $loan): View|RedirectResponse
    {
        if ($loan->status !== 'Dipinjam') {
            return redirect()->route('loans.index')
                ->with('error', 'Peminjaman yang sudah dikembalikan tidak dapat diubah');
        }

        return view('loans.edit', [
            'loan' => $loan,
            'borrowers' => Borrower::orderBy('name')->get(),
            'items' => Item::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Loan $loan): RedirectResponse
    {
        $validated = $this->validateLoan($request);
        $alreadyReturned = false;
        $availableStock = null;

        DB::transaction(function () use ($loan, $validated, &$alreadyReturned, &$availableStock) {
            // Kunci baris pinjaman lebih dulu agar tidak berpacu dengan pengembalian atau penghapusan.
            $lockedLoan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($lockedLoan->status !== 'Dipinjam') {
                $alreadyReturned = true;
                return;
            }

            $oldItemId = (int) $lockedLoan->item_id;
            $newItemId = (int) $validated['item_id'];
            $oldQty = (int) $lockedLoan->quantity;
            $newQty = (int) $validated['quantity'];

            if ($oldItemId === $newItemId) {
                $item = Item::lockForUpdate()->findOrFail($oldItemId);
                $maxAvailable = $item->stock + $oldQty;

                if ($newQty > $maxAvailable) {
                    $availableStock = $maxAvailable;
                    return;
                }

                $diff = $newQty - $oldQty;
                if ($diff > 0) {
                    $item->decrement('stock', $diff);
                } elseif ($diff < 0) {
                    $item->increment('stock', -$diff);
                }
            } else {
                // Kunci kedua barang berdasar urutan id untuk mencegah deadlock.
                $ids = [$oldItemId, $newItemId];
                sort($ids);
                $lockedItems = Item::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $oldItem = $lockedItems->get($oldItemId);
                $newItem = $lockedItems->get($newItemId);

                if ($newQty > $newItem->stock) {
                    $availableStock = $newItem->stock;
                    return;
                }

                $oldItem->increment('stock', $oldQty);
                $newItem->decrement('stock', $newQty);
            }

            $lockedLoan->update($validated);
        });

        if ($alreadyReturned) {
            return redirect()->route('loans.index')
                ->with('error', 'Peminjaman yang sudah dikembalikan tidak dapat diubah');
        }

        if ($availableStock !== null) {
            return back()
                ->withInput()
                ->withErrors(['quantity' => "Jumlah pinjam melebihi stok tersedia ({$availableStock} unit)"])
                ->with('error', "Stok barang tidak mencukupi (tersedia {$availableStock} unit)");
        }

        return redirect()->route('loans.index')->with('status', 'Peminjaman berhasil diperbarui');
    }

    public function markReturned(Loan $loan): RedirectResponse
    {
        $alreadyReturned = false;

        DB::transaction(function () use ($loan, &$alreadyReturned) {
            $lockedLoan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($lockedLoan->status !== 'Dipinjam') {
                $alreadyReturned = true;
                return;
            }

            $item = Item::lockForUpdate()->findOrFail($lockedLoan->item_id);
            $item->increment('stock', $lockedLoan->quantity);

            $lockedLoan->update([
                'status' => 'Dikembalikan',
                'return_date' => now()->toDateString(),
            ]);
        });

        if ($alreadyReturned) {
            return redirect()->route('loans.index')
                ->with('error', 'Peminjaman ini sudah dikembalikan sebelumnya');
        }

        return redirect()->route('loans.index')
            ->with('status', 'Barang berhasil dikembalikan dan stok telah diperbarui');
    }

    public function destroy(Loan $loan): RedirectResponse
    {
        DB::transaction(function () use ($loan) {
            $lockedLoan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($lockedLoan->status === 'Dipinjam') {
                $item = Item::lockForUpdate()->findOrFail($lockedLoan->item_id);
                $item->increment('stock', $lockedLoan->quantity);
            }

            $lockedLoan->delete();
        });

        return redirect()->route('loans.index')->with('status', 'Data peminjaman berhasil dihapus');
    }

    private function validateLoan(Request $request): array
    {
        return $request->validate([
            'borrower_id' => ['required', 'exists:borrowers,id'],
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'loan_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:loan_date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'borrower_id.required' => 'Peminjam wajib dipilih',
            'borrower_id.exists' => 'Peminjam tidak valid',
            'item_id.required' => 'Barang wajib dipilih',
            'item_id.exists' => 'Barang tidak valid',
            'quantity.required' => 'Jumlah pinjam wajib diisi',
            'quantity.integer' => 'Jumlah pinjam harus berupa angka bulat',
            'quantity.min' => 'Jumlah pinjam minimal 1 unit',
            'loan_date.required' => 'Tanggal pinjam wajib diisi',
            'loan_date.date' => 'Format tanggal pinjam tidak valid',
            'due_date.required' => 'Tanggal jatuh tempo wajib diisi',
            'due_date.date' => 'Format tanggal jatuh tempo tidak valid',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo harus sama atau setelah tanggal pinjam',
            'notes.max' => 'Catatan maksimal 500 karakter',
        ]);
    }
}


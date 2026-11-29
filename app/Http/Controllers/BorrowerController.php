<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BorrowerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->get('q') ?? '');
        $type = $request->get('type') ?? '';

        $borrowers = Borrower::withCount([
            'loans as active_loans_count' => fn ($query) => $query->where('status', 'Dipinjam'),
        ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('identity_number', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($type !== '', function ($query) use ($type) {
                $query->where('type', $type);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('borrowers.index', [
            'borrowers' => $borrowers,
            'search' => $search,
            'type' => $type,
        ]);
    }

    public function create(): View
    {
        return view('borrowers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBorrower($request);

        Borrower::create($validated);

        return redirect()->route('borrowers.index')->with('status', 'Peminjam berhasil ditambahkan');
    }

    public function edit(Borrower $borrower): View
    {
        return view('borrowers.edit', [
            'borrower' => $borrower,
        ]);
    }

    public function update(Request $request, Borrower $borrower): RedirectResponse
    {
        $validated = $this->validateBorrower($request, $borrower);

        $borrower->update($validated);

        return redirect()->route('borrowers.index')->with('status', 'Peminjam berhasil diperbarui');
    }

    public function destroy(Borrower $borrower): RedirectResponse
    {
        if ($borrower->loans()->exists()) {
            return redirect()->route('borrowers.index')
                ->with('error', 'Peminjam tidak dapat dihapus karena masih memiliki riwayat peminjaman');
        }

        $borrower->delete();

        return redirect()->route('borrowers.index')->with('status', 'Peminjam berhasil dihapus');
    }

    private function validateBorrower(Request $request, ?Borrower $borrower = null): array
    {
        return $request->validate([
            'identity_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('borrowers', 'identity_number')->ignore($borrower?->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:Mahasiswa,Dosen,Staf'],
            'department' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('borrowers', 'email')->ignore($borrower?->id),
            ],
        ], [
            'identity_number.required' => 'Nomor identitas wajib diisi',
            'identity_number.max' => 'Nomor identitas maksimal 30 karakter',
            'identity_number.unique' => 'Nomor identitas sudah terdaftar',
            'name.required' => 'Nama peminjam wajib diisi',
            'name.max' => 'Nama peminjam maksimal 150 karakter',
            'type.required' => 'Jenis peminjam wajib dipilih',
            'type.in' => 'Jenis peminjam tidak valid',
            'department.required' => 'Program studi / unit wajib diisi',
            'department.max' => 'Program studi / unit maksimal 100 karakter',
            'phone.required' => 'Nomor telepon wajib diisi',
            'phone.max' => 'Nomor telepon maksimal 25 karakter',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.max' => 'Email maksimal 150 karakter',
            'email.unique' => 'Email sudah terdaftar',
        ]);
    }
}


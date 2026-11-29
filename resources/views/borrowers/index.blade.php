@extends('layouts.app')

@section('title', 'Peminjam')

@section('content')
    <div class="border-bottom pb-3 mb-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <h1 class="h3 fw-bold mb-1">Daftar Peminjam</h1>
            <p class="text-secondary mb-0">Kelola data peminjam alat laboratorium</p>
        </div>
        <a href="{{ route('borrowers.create') }}" class="btn btn-simalab">Tambah Peminjam</a>
    </div>

    <form method="GET" action="{{ route('borrowers.index') }}" class="row g-2 mb-3">
        <div class="col-12 col-sm-5 col-md-4">
            <input type="text" name="q" value="{{ $search }}" class="form-control"
                placeholder="Cari NIM/NIP, nama, unit, atau email" aria-label="Cari peminjam">
        </div>
        <div class="col-12 col-sm-4 col-md-3">
            <select name="type" class="form-select" aria-label="Filter jenis peminjam">
                <option value="">Semua Jenis</option>
                <option value="Mahasiswa" @selected($type === 'Mahasiswa')>Mahasiswa</option>
                <option value="Dosen" @selected($type === 'Dosen')>Dosen</option>
                <option value="Staf" @selected($type === 'Staf')>Staf</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-simalab">Filter</button>
        </div>
        @if ($search !== '' || $type !== '')
            <div class="col-auto">
                <a href="{{ route('borrowers.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        @endif
    </form>

    <div class="card">
        @if ($borrowers->isEmpty())
            <div class="card-body text-center py-5">
                @if ($search !== '' || $type !== '')
                    <p class="fw-semibold mb-1">Peminjam tidak ditemukan</p>
                    <p class="text-secondary small mb-3">Tidak ada peminjam yang cocok dengan pencarian atau filter yang dipilih</p>
                    <a href="{{ route('borrowers.index') }}" class="btn btn-outline-secondary btn-sm">Reset filter</a>
                @else
                    <p class="fw-semibold mb-1">Belum ada data peminjam</p>
                    <p class="text-secondary small mb-3">Tambahkan data peminjam pertama untuk mencatat peminjaman alat</p>
                    <a href="{{ route('borrowers.create') }}" class="btn btn-simalab btn-sm">Tambah Peminjam</a>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>No. Identitas</th>
                            <th>Nama</th>
                            <th>Jenis</th>
                            <th>Prodi / Unit</th>
                            <th>Kontak</th>
                            <th>Pinjaman Aktif</th>
                            <th class="text-end" style="width: 170px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($borrowers as $borrower)
                            <tr>
                                <td>{{ $borrowers->firstItem() + $loop->index }}</td>
                                <td class="fw-semibold">{{ $borrower->identity_number }}</td>
                                <td>{{ $borrower->name }}</td>
                                <td>
                                    @if ($borrower->type === 'Mahasiswa')
                                        <span class="badge badge-simalab">Mahasiswa</span>
                                    @elseif ($borrower->type === 'Dosen')
                                        <span class="badge text-bg-primary">Dosen</span>
                                    @else
                                        <span class="badge text-bg-secondary">Staf</span>
                                    @endif
                                </td>
                                <td class="text-secondary">{{ $borrower->department }}</td>
                                <td>
                                    <div>{{ $borrower->phone }}</div>
                                    <div class="small text-secondary">{{ $borrower->email }}</div>
                                </td>
                                <td>
                                    @if ($borrower->active_loans_count > 0)
                                        <span class="badge badge-simalab">{{ $borrower->active_loans_count }} aktif</span>
                                    @else
                                        <span class="text-secondary">0</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('borrowers.edit', $borrower) }}"
                                            class="btn btn-outline-secondary btn-sm">Edit</a>
                                        <form method="POST" action="{{ route('borrowers.destroy', $borrower) }}"
                                            onsubmit="return confirm('Hapus data peminjam ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($borrowers->hasPages())
                <div class="card-footer bg-white">
                    {{ $borrowers->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection


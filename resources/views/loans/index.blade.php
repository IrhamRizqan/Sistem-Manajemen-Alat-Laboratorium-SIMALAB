@extends('layouts.app')

@section('title', 'Peminjaman')

@section('content')
    <div class="border-bottom pb-3 mb-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <h1 class="h3 fw-bold mb-1">Daftar Peminjaman</h1>
            <p class="text-secondary mb-0">Kelola transaksi peminjaman dan pengembalian alat laboratorium</p>
        </div>
        <a href="{{ route('loans.create') }}" class="btn btn-simalab">Tambah Peminjaman</a>
    </div>

    <form method="GET" action="{{ route('loans.index') }}" class="row g-2 mb-3">
        <div class="col-12 col-sm-5 col-md-4">
            <input type="text" name="q" value="{{ $search }}" class="form-control"
                placeholder="Cari peminjam, kode/nama barang, atau catatan" aria-label="Cari peminjaman">
        </div>
        <div class="col-12 col-sm-4 col-md-3">
            <select name="status" class="form-select" aria-label="Filter status peminjaman">
                <option value="">Semua Status</option>
                <option value="Dipinjam" @selected($status === 'Dipinjam')>Dipinjam</option>
                <option value="Dikembalikan" @selected($status === 'Dikembalikan')>Dikembalikan</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-simalab">Filter</button>
        </div>
        @if ($search !== '' || $status !== '')
            <div class="col-auto">
                <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        @endif
    </form>

    <div class="card">
        @if ($loans->isEmpty())
            <div class="card-body text-center py-5">
                @if ($search !== '' || $status !== '')
                    <p class="fw-semibold mb-1">Peminjaman tidak ditemukan</p>
                    <p class="text-secondary small mb-3">Tidak ada transaksi yang cocok dengan pencarian atau filter yang dipilih</p>
                    <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary btn-sm">Reset filter</a>
                @else
                    <p class="fw-semibold mb-1">Belum ada data peminjaman</p>
                    <p class="text-secondary small mb-3">Catat transaksi peminjaman alat laboratorium pertama</p>
                    <a href="{{ route('loans.create') }}" class="btn btn-simalab btn-sm">Tambah Peminjaman</a>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>Peminjam</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Tanggal</th>
                            <th>Petugas</th>
                            <th>Status</th>
                            <th class="text-end" style="width: 240px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($loans as $loan)
                            <tr>
                                <td>{{ $loans->firstItem() + $loop->index }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $loan->borrower->name }}</div>
                                    <div class="small text-secondary">{{ $loan->borrower->identity_number }} · {{ $loan->borrower->type }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $loan->item->name }}</div>
                                    <div class="small text-secondary">{{ $loan->item->code }}</div>
                                    @if ($loan->notes)
                                        <div class="small text-secondary text-truncate" style="max-width: 220px;" title="{{ $loan->notes }}">
                                            {{ $loan->notes }}
                                        </div>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $loan->quantity }} unit</td>
                                <td class="small">
                                    <div>Pinjam: {{ $loan->loan_date->format('d/m/Y') }}</div>
                                    <div>
                                        Tempo: {{ $loan->due_date->format('d/m/Y') }}
                                        @if ($loan->status === 'Dipinjam' && $loan->due_date->lt(today()))
                                            <span class="text-danger fw-semibold">(Terlambat)</span>
                                        @endif
                                    </div>
                                    @if ($loan->return_date)
                                        <div class="text-success">Kembali: {{ $loan->return_date->format('d/m/Y') }}</div>
                                    @endif
                                </td>
                                <td class="text-secondary">{{ $loan->user->name }}</td>
                                <td>
                                    @if ($loan->status === 'Dipinjam')
                                        <span class="badge badge-simalab">Dipinjam</span>
                                    @else
                                        <span class="badge text-bg-success">Dikembalikan</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        @if ($loan->status === 'Dipinjam')
                                            <form method="POST" action="{{ route('loans.return', $loan) }}"
                                                onsubmit="return confirm('Tandai barang ini sudah dikembalikan?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-simalab btn-sm">Kembalikan</button>
                                            </form>
                                            <a href="{{ route('loans.edit', $loan) }}"
                                                class="btn btn-outline-secondary btn-sm">Edit</a>
                                        @endif
                                        <form method="POST" action="{{ route('loans.destroy', $loan) }}"
                                            onsubmit="return confirm('Hapus data peminjaman ini?')">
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

            @if ($loans->hasPages())
                <div class="card-footer bg-white">
                    {{ $loans->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection


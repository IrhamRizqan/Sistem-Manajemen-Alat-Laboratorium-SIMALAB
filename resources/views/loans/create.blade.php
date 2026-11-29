@extends('layouts.app')

@section('title', 'Tambah Peminjaman')

@section('content')
    <div class="border-bottom pb-3 mb-4 d-flex justify-content-between align-items-center gap-2">
        <h1 class="h3 fw-bold mb-0">Tambah Peminjaman</h1>
        <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    @if ($borrowers->isEmpty())
        <div class="alert alert-warning d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2"
            role="alert">
            <span>Belum ada peminjam tersedia, tambahkan data peminjam terlebih dahulu</span>
            <a href="{{ route('borrowers.create') }}" class="btn btn-simalab btn-sm">Tambah Peminjam</a>
        </div>
    @endif

    @if ($items->isEmpty())
        <div class="alert alert-warning d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2"
            role="alert">
            <span>Belum ada barang tersedia, tambahkan data barang terlebih dahulu</span>
            <a href="{{ route('items.create') }}" class="btn btn-simalab btn-sm">Tambah Barang</a>
        </div>
    @endif

    <div class="row">
        <div class="col-12 col-lg-8">
            <div class="card card-simalab">
                <div class="card-body p-4">
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">Periksa kembali isi formulir di bawah ini</div>
                    @endif

                    <form method="POST" action="{{ route('loans.store') }}" novalidate>
                        @csrf

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="borrower_id" class="form-label">Peminjam</label>
                                <select id="borrower_id" name="borrower_id"
                                    class="form-select @error('borrower_id') is-invalid @enderror" required autofocus>
                                    <option value="">Pilih peminjam</option>
                                    @foreach ($borrowers as $borrower)
                                        <option value="{{ $borrower->id }}" @selected(old('borrower_id') == $borrower->id)>
                                            {{ $borrower->identity_number }} - {{ $borrower->name }} ({{ $borrower->type }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('borrower_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="item_id" class="form-label">Barang</label>
                                <select id="item_id" name="item_id"
                                    class="form-select @error('item_id') is-invalid @enderror" required>
                                    <option value="">Pilih barang</option>
                                    @foreach ($items as $item)
                                        <option value="{{ $item->id }}" @selected(old('item_id') == $item->id)>
                                            {{ $item->code }} - {{ $item->name }} (Stok: {{ $item->stock }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('item_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="quantity" class="form-label">Jumlah Pinjam</label>
                                <input id="quantity" type="number" name="quantity" min="1"
                                    value="{{ old('quantity', 1) }}"
                                    class="form-control @error('quantity') is-invalid @enderror" required>
                                @error('quantity')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="loan_date" class="form-label">Tanggal Pinjam</label>
                                <input id="loan_date" type="date" name="loan_date"
                                    value="{{ old('loan_date', now()->toDateString()) }}"
                                    class="form-control @error('loan_date') is-invalid @enderror" required>
                                @error('loan_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="due_date" class="form-label">Tanggal Jatuh Tempo</label>
                                <input id="due_date" type="date" name="due_date"
                                    value="{{ old('due_date', now()->addDays(7)->toDateString()) }}"
                                    class="form-control @error('due_date') is-invalid @enderror" required>
                                @error('due_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="notes" class="form-label">Catatan (Opsional)</label>
                                <textarea id="notes" name="notes" rows="3"
                                    class="form-control @error('notes') is-invalid @enderror"
                                    placeholder="Keperluan praktikum, ruang penggunaan, atau keterangan tambahan">{{ old('notes') }}</textarea>
                                @error('notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-simalab">Simpan Peminjaman</button>
                            <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection


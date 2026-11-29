@extends('layouts.app')

@section('title', 'Edit Peminjam')

@section('content')
    <div class="border-bottom pb-3 mb-4 d-flex justify-content-between align-items-center gap-2">
        <h1 class="h3 fw-bold mb-0">Edit Peminjam</h1>
        <a href="{{ route('borrowers.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="row">
        <div class="col-12 col-lg-8">
            <div class="card card-simalab">
                <div class="card-body p-4">
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">Periksa kembali isi formulir di bawah ini</div>
                    @endif

                    <form method="POST" action="{{ route('borrowers.update', $borrower) }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            <div class="col-12 col-md-5">
                                <label for="identity_number" class="form-label">Nomor Identitas (NIM / NIP)</label>
                                <input id="identity_number" type="text" name="identity_number"
                                    value="{{ old('identity_number', $borrower->identity_number) }}"
                                    class="form-control @error('identity_number') is-invalid @enderror"
                                    placeholder="Contoh: 10123001" required autofocus>
                                @error('identity_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-7">
                                <label for="name" class="form-label">Nama Lengkap</label>
                                <input id="name" type="text" name="name" value="{{ old('name', $borrower->name) }}"
                                    class="form-control @error('name') is-invalid @enderror"
                                    placeholder="Contoh: Ahmad Fauzan" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="type" class="form-label">Jenis Peminjam</label>
                                <select id="type" name="type"
                                    class="form-select @error('type') is-invalid @enderror" required>
                                    <option value="">Pilih jenis</option>
                                    <option value="Mahasiswa" @selected(old('type', $borrower->type) === 'Mahasiswa')>Mahasiswa</option>
                                    <option value="Dosen" @selected(old('type', $borrower->type) === 'Dosen')>Dosen</option>
                                    <option value="Staf" @selected(old('type', $borrower->type) === 'Staf')>Staf</option>
                                </select>
                                @error('type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="department" class="form-label">Program Studi / Unit</label>
                                <input id="department" type="text" name="department"
                                    value="{{ old('department', $borrower->department) }}"
                                    class="form-control @error('department') is-invalid @enderror"
                                    placeholder="Contoh: Teknik Informatika" required>
                                @error('department')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="phone" class="form-label">Nomor Telepon</label>
                                <input id="phone" type="text" name="phone" value="{{ old('phone', $borrower->phone) }}"
                                    class="form-control @error('phone') is-invalid @enderror"
                                    placeholder="Contoh: 081234567890" required>
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input id="email" type="email" name="email" value="{{ old('email', $borrower->email) }}"
                                    class="form-control @error('email') is-invalid @enderror"
                                    placeholder="Contoh: ahmad@kampus.ac.id" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-simalab">Simpan Perubahan</button>
                            <a href="{{ route('borrowers.index') }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection


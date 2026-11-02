
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| READ: Menampilkan, mencari, dan memfilter mahasiswa
|--------------------------------------------------------------------------
*/

Route::get('/mahasiswa', function (Request $request) {
    try {
        $pdo = DB::connection()->getPdo();

        $kataKunci = trim($request->query('q', ''));
        $filterProgramStudiId = $request->query('program_studi_id', '');

        $sql = '
            SELECT m.id, m.nim, m.nama, m.email, m.usia,
                   m.program_studi_id, p.nama_prodi
            FROM mahasiswa AS m
            JOIN program_studi AS p
                ON p.id = m.program_studi_id
            WHERE 1 = 1
        ';

        $parameter = [];

        if ($kataKunci !== '') {
            $sql .= '
                AND (
                    m.nim LIKE :kata_kunci_nim
                    OR m.nama LIKE :kata_kunci_nama
                    OR m.email LIKE :kata_kunci_email
                )
            ';

            $polaPencarian = '%' . $kataKunci . '%';

            $parameter['kata_kunci_nim'] = $polaPencarian;
            $parameter['kata_kunci_nama'] = $polaPencarian;
            $parameter['kata_kunci_email'] = $polaPencarian;
        }

        if (
            $filterProgramStudiId !== ''
            && ctype_digit((string) $filterProgramStudiId)
        ) {
            $sql .= ' AND m.program_studi_id = :filter_prodi';
            $parameter['filter_prodi'] = (int) $filterProgramStudiId;
        }

        $sql .= ' ORDER BY m.nim';

        $pernyataanMahasiswa = $pdo->prepare($sql);
        $pernyataanMahasiswa->execute($parameter);

        $daftarMahasiswa = $pernyataanMahasiswa->fetchAll(
            \PDO::FETCH_ASSOC
        );

        $pernyataanProdi = $pdo->prepare(
            'SELECT id, nama_prodi
             FROM program_studi
             ORDER BY nama_prodi'
        );
        $pernyataanProdi->execute();

        $daftarProgramStudi = $pernyataanProdi->fetchAll(
            \PDO::FETCH_ASSOC
        );

        return view('mahasiswa', compact(
            'daftarMahasiswa',
            'daftarProgramStudi',
            'kataKunci',
            'filterProgramStudiId'
        ));
    } catch (\Throwable $error) {
        report($error);

        return response(
            'Data tidak dapat dibaca. Periksa koneksi dan query.',
            500
        );
    }
})->name('mahasiswa.index');


/*
|--------------------------------------------------------------------------
| CREATE: Menambahkan mahasiswa
|--------------------------------------------------------------------------
*/

Route::post('/mahasiswa', function (Request $request) {
    $data = $request->validate([
        'nim' => ['required', 'string', 'max:10'],
        'nama' => ['required', 'string', 'max:100'],
        'email' => ['required', 'email', 'max:100'],
        'usia' => ['required', 'integer', 'min:15', 'max:100'],
        'program_studi_id' => [
            'required',
            'integer',
            'exists:program_studi,id',
        ],
    ]);

    try {
        $pdo = DB::connection()->getPdo();

        $cekDuplikat = $pdo->prepare(
            'SELECT COUNT(*)
             FROM mahasiswa
             WHERE nim = :nim OR email = :email'
        );

        $cekDuplikat->execute([
            'nim' => $data['nim'],
            'email' => $data['email'],
        ]);

        if ((int) $cekDuplikat->fetchColumn() > 0) {
            return back()->withInput()->with(
                'gagal',
                'NIM atau email sudah digunakan.'
            );
        }

        $simpan = $pdo->prepare(
            'INSERT INTO mahasiswa
                (nim, nama, email, usia, program_studi_id)
             VALUES
                (:nim, :nama, :email, :usia, :program_studi_id)'
        );

        $simpan->execute([
            'nim' => $data['nim'],
            'nama' => $data['nama'],
            'email' => $data['email'],
            'usia' => $data['usia'],
            'program_studi_id' => $data['program_studi_id'],
        ]);

        return redirect()->route('mahasiswa.index')->with(
            'berhasil',
            'Data mahasiswa berhasil ditambahkan.'
        );
    } catch (\Throwable $error) {
        report($error);

        return back()->withInput()->with(
            'gagal',
            'Data gagal disimpan. Periksa koneksi dan data.'
        );
    }
})->name('mahasiswa.store');


/*
|--------------------------------------------------------------------------
| EDIT: Menampilkan formulir edit
|--------------------------------------------------------------------------
*/

Route::get('/mahasiswa/{id}/edit', function ($id) {
    try {
        $pdo = DB::connection()->getPdo();

        $pernyataan = $pdo->prepare(
            'SELECT id, nim, nama, email, usia, program_studi_id
             FROM mahasiswa
             WHERE id = :id'
        );

        $pernyataan->execute(['id' => $id]);

        $mahasiswa = $pernyataan->fetch(\PDO::FETCH_ASSOC);

        if (!$mahasiswa) {
            return redirect()->route('mahasiswa.index')->with(
                'gagal',
                'Data mahasiswa tidak ditemukan.'
            );
        }

        $pernyataanProdi = $pdo->prepare(
            'SELECT id, nama_prodi
             FROM program_studi
             ORDER BY nama_prodi'
        );

        $pernyataanProdi->execute();

        $daftarProgramStudi = $pernyataanProdi->fetchAll(
            \PDO::FETCH_ASSOC
        );

        return view('mahasiswa-edit', compact(
            'mahasiswa',
            'daftarProgramStudi'
        ));
    } catch (\Throwable $error) {
        report($error);

        return redirect()->route('mahasiswa.index')->with(
            'gagal',
            'Data mahasiswa gagal dibaca.'
        );
    }
})->name('mahasiswa.edit');


/*
|--------------------------------------------------------------------------
| UPDATE: Memperbarui data mahasiswa
|--------------------------------------------------------------------------
*/

Route::put('/mahasiswa/{id}', function (Request $request, $id) {
    $data = $request->validate([
        'nim' => ['required', 'string', 'max:10'],
        'nama' => ['required', 'string', 'max:100'],
        'email' => ['required', 'email', 'max:100'],
        'usia' => ['required', 'integer', 'min:15', 'max:100'],
        'program_studi_id' => [
            'required',
            'integer',
            'exists:program_studi,id',
        ],
    ]);

    try {
        $pdo = DB::connection()->getPdo();

        // Pastikan mahasiswa yang sedang diedit benar-benar ada.
        $cekData = $pdo->prepare(
            'SELECT COUNT(*) FROM mahasiswa WHERE id = :id'
        );

        $cekData->execute(['id' => $id]);

        if ((int) $cekData->fetchColumn() === 0) {
            return redirect()->route('mahasiswa.index')->with(
                'gagal',
                'Data mahasiswa tidak ditemukan.'
            );
        }

        // Periksa duplikat tanpa menghitung data milik sendiri.
        $cekDuplikat = $pdo->prepare(
            'SELECT COUNT(*)
             FROM mahasiswa
             WHERE (nim = :nim OR email = :email)
               AND id <> :id'
        );

        $cekDuplikat->execute([
            'nim' => $data['nim'],
            'email' => $data['email'],
            'id' => $id,
        ]);

        if ((int) $cekDuplikat->fetchColumn() > 0) {
            return back()->withInput()->with(
                'gagal',
                'NIM atau email sudah digunakan mahasiswa lain.'
            );
        }

        $pernyataan = $pdo->prepare(
            'UPDATE mahasiswa
             SET nim = :nim,
                 nama = :nama,
                 email = :email,
                 usia = :usia,
                 program_studi_id = :program_studi_id
             WHERE id = :id'
        );

        $pernyataan->execute([
            'nim' => $data['nim'],
            'nama' => $data['nama'],
            'email' => $data['email'],
            'usia' => $data['usia'],
            'program_studi_id' => $data['program_studi_id'],
            'id' => $id,
        ]);

        return redirect()->route('mahasiswa.index')->with(
            'berhasil',
            'Data mahasiswa berhasil diperbarui.'
        );
    } catch (\Throwable $error) {
        report($error);

        return back()->withInput()->with(
            'gagal',
            'Data gagal diperbarui. Periksa koneksi dan data.'
        );
    }
})->name('mahasiswa.update');


/*
|--------------------------------------------------------------------------
| DELETE: Menghapus mahasiswa
|--------------------------------------------------------------------------
*/

Route::delete('/mahasiswa/{id}', function ($id) {
    try {
        $pdo = DB::connection()->getPdo();

        $pernyataan = $pdo->prepare(
            'DELETE FROM mahasiswa WHERE id = :id'
        );

        $pernyataan->execute(['id' => $id]);

        if ($pernyataan->rowCount() === 0) {
            return redirect()->route('mahasiswa.index')->with(
                'gagal',
                'Data mahasiswa tidak ditemukan.'
            );
        }

        return redirect()->route('mahasiswa.index')->with(
            'berhasil',
            'Data mahasiswa berhasil dihapus.'
        );
    } catch (\Throwable $error) {
        report($error);

        return redirect()->route('mahasiswa.index')->with(
            'gagal',
            'Data gagal dihapus. Periksa koneksi atau relasi database.'
        );
    }
})->name('mahasiswa.destroy');

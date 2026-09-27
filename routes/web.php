<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});
Route::get('/pertemuan2', function () {
    $nama = 'Neza Khairunnisa Rahmah'; // ganti dengan nama kamu sendiri
    $nilai = [60, 55, 90, 70, 85];     // ubah jadi 5 nilai integer sesuai keinginan

    $jumlah = 0;
    foreach ($nilai as $n) {
        $jumlah += $n;
    }
    $rataRata = $jumlah / count($nilai);

    if ($rataRata >= 75) {
        $status = 'Lulus';
    } else {
        $status = 'Perlu Perbaikan';
    }

    return view('pertemuan2', [
        'nama' => $nama,
        'nilai' => $nilai,
        'rataRata' => $rataRata,
        'status' => $status,
    ]);
});
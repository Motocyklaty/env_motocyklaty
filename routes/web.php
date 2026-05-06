<?php

use Illuminate\Support\Facades\Route;
use App\Models\Letter;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/admin/letters/{letter}/print-sale', function (Letter $letter) {
    return view('prints.sale-contract', compact('letter'));
})->name('letters.print-sale');


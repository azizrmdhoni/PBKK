<?php

use Illuminate\Support\Facades\Route;

Route::get('/sapaan', function () {
    return '
        <h1>Hai, Sobat!</h1>
        <form action="/balasan" method="get">
            <button type="submit">Balas sapaan</button>
        </form>
    ';
});

Route::get('/balasan', function () {
    return '
        <h1>Hai juga, Sobat!</h1>
        <a href="/sapaan">Kembali ke halaman sapaan</a>
    ';
});
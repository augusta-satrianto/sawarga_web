<?php

namespace App\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;

abstract class Controller
{
    // Hentikan proses dan tampilkan pesan kesalahan.
    // 403/404: halaman error. Selain itu: kembali ke form sebelumnya dengan pesan + isian lama tetap terisi.
    protected function fail(string $pesan, int $code = 422): never
    {
        if (in_array($code, [403, 404], true)) {
            abort($code, $pesan);
        }

        throw new HttpResponseException(redirect()->back()->withInput()->withErrors(['pesan' => $pesan]));
    }
}

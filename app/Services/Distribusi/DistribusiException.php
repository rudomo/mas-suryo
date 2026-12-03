<?php

namespace App\Services\Distribusi;

use RuntimeException;

/** Pelanggaran aturan distribusi/BAST; pesannya (bahasa Indonesia) aman ditampilkan ke pengguna. */
class DistribusiException extends RuntimeException
{
}

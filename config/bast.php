<?php

return [

    /*
    | Perangkat Daerah penerbit BAST (Dinas Kominfo). Nama ini dicocokkan dengan perangkat_daerahs.nama
    | (huruf besar/kecil dan spasi berlebih diabaikan); alamat, telepon, website, dan email di kop surat
    | diambil dari barisnya.
    */
    'penerbit' => env('BAST_PENERBIT', 'Dinas Komunikasi, Informatika dan Statistik'),

    /* Kota pada baris tempat dan tanggal di atas tanda tangan. */
    'kota' => env('BAST_KOTA', 'Ponorogo'),

    /* Teks paragraf pembuka dan penutup pada dokumen BAST. */
    'teks' => [
        'penarikan' => [
            'pembuka' => '<strong>PIHAK KESATU</strong> telah melaksanakan <strong>pelepasan dan penarikan</strong> peralatan infrastruktur jaringan internet dari <strong>PIHAK KEDUA</strong> dengan rincian sebagai berikut:',
            'penutup' => 'Perangkat tersebut telah ditarik kembali ke Gudang Bidang Aptika, Dinas Kominfo Kabupaten Ponorogo untuk pencatatan inventaris dan tindak lanjut pemeliharaan.',
        ],
        'penyerahan' => [
            'pembuka' => '<strong>PIHAK KESATU</strong> telah melaksanakan <strong>pemasangan dan penyerahan</strong> peralatan infrastruktur jaringan internet kepada <strong>PIHAK KEDUA</strong> dengan rincian sebagai berikut:',
            'penutup' => 'Perangkat tersebut merupakan aset inventaris Bidang Aptika, Dinas Kominfo Kabupaten Ponorogo yang dipinjampakaikan untuk mendukung kelancaran konektivitas jaringan pemerintahan pada Perangkat Daerah terkait.',
        ],
    ],

];

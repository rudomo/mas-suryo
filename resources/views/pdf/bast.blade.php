<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $judul }} {{ $nomor }}</title>
    <style>
        @page {
            margin: 12mm 18mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12pt;
            color: #000;
            line-height: 1.35;
        }

        table {
            border-collapse: collapse;
            /* border: 1px solid #111; */
        }

        p {
            margin: 0;
        }

        .kop {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 6px;
        }

        .kop td {
            vertical-align: middle;
        }

        /*
        .kop .logo {
            width: 80px;
        } */

        .kop img {
            width: 90px;
        }

        .kop .teks {
            text-align: center;
        }

        .tengah {
            text-align: center;
        }

        .judul {
            margin-top: 14px;
            text-transform: uppercase;
            text-decoration: underline;
            text-align: center;
        }

        .nomor {
            margin: 2px 0 12px;
            text-align: center;
        }

        .justify {
            text-align: justify;
            margin-bottom: 8px;
        }

        .pihak {
            margin: 0 0 8px 24px;
        }

        .pihak td {
            padding: 0 0 1px;
            vertical-align: top;
        }

        .barang {
            width: 100%;
            margin: 6px 0 10px;
            font-size: 11pt;
        }

        .barang th,
        .barang td {
            border: 1px solid #000;
            padding: 4px 5px;
            vertical-align: top;
            text-align: left;
        }

        .barang th {
            background: #e8e8e8;
        }

        .barang tr {
            page-break-inside: avoid;
        }

        .kecil {
            font-size: 9pt;
            color: #333;
        }

        .ttd {
            width: 100%;
            margin-top: 14px;
            page-break-inside: avoid;
        }

        .ttd td {
            text-align: left;
            vertical-align: top;
            padding: 0;
        }
    </style>
</head>

<body>
    <table class="kop">
        <tr>
            <td class="logo">
                @if ($kop['logo'])
                    <img src="{{ $kop['logo'] }}" alt="">
                @endif
            </td>
            <td class="teks">
                <p style="font-size: 13pt;  text-transform: uppercase;">Pemerintah Kabupaten Ponorogo</p>
                <p style="font-size: 16pt; font-weight: bold; text-transform: uppercase;">{{ $kop['nama'] }}</p>
                @if ($kop['alamat'])
                    <p style="font-size: 11pt;">{{ $kop['alamat'] }}</p>
                @endif
                @if ($kop['telepon'])
                    <p style="font-size: 11pt;">Telepon/Faksimile: {{ $kop['telepon'] }}</p>
                @endif
                @if ($kop['website'] || $kop['email'])
                    <p style="font-size: 11pt;">
                @endif
                @if ($kop['website'])
                    Laman: {{ $kop['website'] }}
                @endif
                @if ($kop['email'])
                    Pos-el: {{ $kop['email'] }}
                @endif
                @if ($kop['website'] || $kop['email'])
                    </p>
                @endif
            </td>
        </tr>
    </table>

    <p class="judul">{{ $judul }}</p>
    <p class="nomor">No: {{ $nomor }}</p>

    <p class="justify">Pada hari ini, tanggal <strong>{{ $tanggal }}</strong>, bertempat di <strong>{{ $namaPd }}</strong>, kami yang bertanda tangan di bawah ini:</p>

    @foreach ([['PIHAK KESATU', $pihakSatu], ['PIHAK KEDUA', $pihakDua]] as [$label, $orang])
        <table class="pihak">
            <tr>
                <td style="width: 100px;">Nama</td>
                <td>: {{ $orang['nama'] }}</td>
            </tr>
            <tr>
                <td>NIP</td>
                <td>: {{ $orang['nip'] }}</td>
            </tr>
            <tr>
                <td>Instansi</td>
                <td>: {{ $orang['instansi'] }}</td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top: 2px;">Selanjutnya disebut <strong>{{ $label }}</strong></td>
            </tr>
        </table>
    @endforeach

    {{-- @if ($penarikan) --}}
    <p class="justify">{!! $pembuka !!}</p>
    {{-- @else --}}
    {{-- <p class="justify"><strong>PIHAK KESATU</strong> telah melaksanakan <strong>pemasangan dan penyerahan</strong> peralatan infrastruktur jaringan internet kepada <strong>PIHAK
                KEDUA</strong> dengan rincian sebagai berikut:</p> --}}
    {{-- @endif --}}

    <table class="barang">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 17%;">Kode / SN Barang</th>
                <th>Jenis &amp; Merk / Tipe</th>
                <th style="width: 29%;">Penempatan / Kondisi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($baris as $i => $b)
                <tr>
                    <td style="text-align: center;">{{ $i + 1 }}.</td>
                    <td>{{ $b['kode'] }}<br>
                        <span class="kecil">{{ $b['serial'] }}</span>
                    </td>
                    <td>
                        {{ $b['nama'] }}<br><span class="kecil">{{ $b['kategori'] }} </span>
                    </td>
                    <td>
                        {{ $b['lokasi'] }}<br><span class="kecil"><strong>Kondis: {{ $b['kondisi'] }}</strong></span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($catatan)
        <p class="justify" style="font-size: 10pt;"><strong>Catatan:</strong> {{ $catatan }}</p>
    @endif
    <p class="justify">{!! $penutup !!}</p>
    {{-- @if ($penarikan)
        <p class="justify">Perangkat tersebut telah ditarik kembali ke Gudang Bidang Aptika, Dinas Kominfo Kabupaten Ponorogo untuk pencatatan inventaris dan tindak lanjut pemeliharaan.</p>
    @else
        <p class="justify">Perangkat tersebut merupakan aset inventaris Bidang Aptika, Dinas Kominfo Kabupaten Ponorogo yang dipinjampakaikan untuk mendukung kelancaran konektivitas jaringan
            pemerintahan pada Perangkat Daerah terkait.</p>
    @endif --}}

    <table class="ttd">
        <tr>
            <td style="width: 40%"></td>
            <td style="width: 20%"></td>
            <td style="padding-bottom: 8px;width: 40%">{{ $kota }}, {{ $tanggal }}</td>
        </tr>
        <tr>
            <td>PIHAK KEDUA,</td>
            <td></td>
            <td>PIHAK KESATU,</td>
        </tr>
        <tr>
            <td>{{ $perananDua }},</td>
            <td></td>
            <td>{{ $perananSatu }},</td>
        </tr>
        <tr>
            <td style="height: 75px;"></td>
            <td></td>
            <td></td>
        </tr>
        <tr>
            <td><strong style="text-decoration: underline;">{{ $pihakDua['nama'] }}</strong><br>NIP. {{ $pihakDua['nip'] }}</td>
            <td></td>
            <td><strong style="text-decoration: underline;">{{ $pihakSatu['nama'] }}</strong><br>NIP. {{ $pihakSatu['nip'] }}</td>
        </tr>
        <tr>
            <td></td>
            <td></td>
            <td></td>
        </tr>
    </table>
</body>

</html>

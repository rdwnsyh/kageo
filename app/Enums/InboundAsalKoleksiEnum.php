<?php

namespace App\Enums;

enum InboundAsalKoleksiEnum: string
{
    case pembelian = 'Pembelian';
    case pembuatan = 'Pembuatan';
    case hibah = 'Hibah';
    case barter = 'Barter';
    case penyelidikan_geologi = 'Penyelidikan Geologi';
    case ekskavasi = 'Ekskavasi';
    case peminjaman = 'Peminjaman';
}

<?php

namespace App\Enums;

enum Role: string
{
    case Mahasiswa = 'mahasiswa';
    case Petugas = 'petugas';
    case Admin = 'admin';
}

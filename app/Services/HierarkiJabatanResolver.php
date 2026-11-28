<?php

namespace App\Services;

use App\Models\Jabatan;
use App\Models\Unit;

class HierarkiJabatanResolver
{
    /**
     * Selesaikan hierarki organisasi 7 tingkat (a - g) untuk sebuah jabatan.
     * Aturan telah teruji pada 5 profil jabatan:
     * - Fungsional di Seksi
     * - Pelaksana di Sub Bagian
     * - Fungsional langsung di bawah Bagian
     * - Struktural Kepala Seksi
     * - Struktural Kepala Bagian
     *
     * @param Jabatan $jabatan
     * @return array<string, string>
     */
    public function resolve(Jabatan $jabatan): array
    {
        $allUnits = Unit::all()->keyBy('id');
        $allStrukturalByUnit = Jabatan::where('kategori', 'Struktural')->get()->keyBy('unit_id');

        $res = [
            'jpt_utama' => '-',
            'jpt_madya' => 'Direktur Jenderal Badilag MA-RI',
            'jpt_pratama' => '-',
            'administrator' => '-',
            'pengawas' => '-',
            'pelaksana' => '-',
            'fungsional' => '-',
        ];

        $kategori = $jabatan->kategori;
        $currUnit = $allUnits->get($jabatan->unit_id);

        if ($kategori === 'Pelaksana') {
            $res['pelaksana'] = $jabatan->nama_jabatan;
        } elseif ($kategori === 'Fungsional') {
            $res['fungsional'] = $jabatan->nama_jabatan;
        } elseif ($kategori === 'Struktural') {
            // Pejabat struktural menduduki tingkatannya sendiri
            if ($currUnit) {
                $tipe = strtolower($currUnit->tipe ?? '');
                if ($tipe === 'divisi') {
                    $res['jpt_pratama'] = $jabatan->nama_jabatan;
                } elseif (in_array($tipe, ['bagian', 'subdirektorat'])) {
                    $res['administrator'] = $jabatan->nama_jabatan;
                } elseif (in_array($tipe, ['seksi', 'subbagian'])) {
                    $res['pengawas'] = $jabatan->nama_jabatan;
                }
            }
        }

        // Telusuri atasan:
        // Jika jabatan Struktural, atasan dimulai dari parent unit-nya
        // Jika non-struktural, atasan dimulai dari unit tempat ia berada
        $walker = ($kategori === 'Struktural') 
            ? ($currUnit && $currUnit->parent_id ? $allUnits->get($currUnit->parent_id) : null)
            : $currUnit;

        while ($walker) {
            $tipe = strtolower($walker->tipe ?? '');
            $head = $allStrukturalByUnit->get($walker->id);
            $headNama = $head ? $head->nama_jabatan : $walker->nama;

            if ($tipe === 'divisi' && $res['jpt_pratama'] === '-') {
                $res['jpt_pratama'] = $headNama;
            } elseif (in_array($tipe, ['bagian', 'subdirektorat']) && $res['administrator'] === '-') {
                $res['administrator'] = $headNama;
            } elseif (in_array($tipe, ['seksi', 'subbagian']) && $res['pengawas'] === '-') {
                $res['pengawas'] = $headNama;
            }

            if ($walker->parent_id && $walker->parent_id != $walker->id) {
                $walker = $allUnits->get($walker->parent_id);
            } else {
                $walker = null;
            }
        }

        return $res;
    }
}


<!-- BAGIAN 16: PRESTASI KERJA YANG DIHARAPKAN -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        16. PRESTASI KERJA YANG DIHARAPKAN
    </div>
    <div class="text-[9.5pt] text-justify leading-relaxed pl-1">
        {{ $uraianTugas->prestasi_kerja ?: 'Baik / Sangat Baik.' }}
    </div>
</div>

<!-- BAGIAN 17: KELAS JABATAN -->
<div class="mt-4 break-inside-avoid">
    <div class="section-header">
        17. KELAS JABATAN
    </div>
    <div class="text-[9.5pt] font-bold pl-1">
        @if($uraianTugas->kelas_jabatan)
            Kelas {{ $uraianTugas->kelas_jabatan }}
        @elseif($jabatan->kls)
            Kelas {{ $jabatan->kls }}
        @else
            -
        @endif
    </div>
</div>

<!-- BLOK PENGESAHAN DOKUMEN / PENUTUP TANDA TANGAN -->
<div class="mt-8 flex justify-end break-inside-avoid text-[9.5pt]">
    <div class="text-left" style="min-width: 260px;">
        <div>
            {{ $uraianTugas->penutup_tempat ?: 'Jakarta' }}, 
            {{ $uraianTugas->penutup_bulan_tahun ?: (date('F Y')) }}
        </div>
        <div class="font-bold mt-1">
            {{ $uraianTugas->penandatangan_jabatan ?: 'Sekretaris Direktorat Jenderal' }}
        </div>
        
        <!-- Ruang Tanda Tangan & Cap -->
        <div class="h-20"></div>

        <div class="font-bold underline">
            {{ $uraianTugas->penandatangan_nama ?: 'Drs. Arief Hidayat, S.H., M.M.' }}
        </div>
        @if($uraianTugas->penandatangan_nip)
            <div>NIP. {{ $uraianTugas->penandatangan_nip }}</div>
        @endif
    </div>
</div>


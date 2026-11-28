<!-- BAGIAN 1 - 3: INFORMASI JABATAN -->
<div class="space-y-2 break-inside-avoid">
    <div class="text-center pb-2 mb-3 border-b border-black">
        <h1 class="text-base font-bold uppercase tracking-wider">INFORMASI JABATAN</h1>
    </div>

    <table class="w-full text-xs" style="border-collapse: collapse;">
        <tbody>
            <!-- 1. Nama Jabatan -->
            <tr>
                <td class="w-8 font-bold align-top py-1">1.</td>
                <td class="w-48 font-bold align-top py-1 uppercase">NAMA JABATAN</td>
                <td class="w-4 align-top py-1">:</td>
                <td class="font-bold align-top py-1 text-slate-900 break-words [overflow-wrap:anywhere]">
                    {{ $jabatan->nama_jabatan }}
                </td>
            </tr>

            <!-- 2. Kode Jabatan -->
            <tr>
                <td class="font-bold align-top py-1">2.</td>
                <td class="font-bold align-top py-1 uppercase">KODE JABATAN</td>
                <td class="align-top py-1">:</td>
                <td class="align-top py-1 font-mono text-slate-800 break-words">
                    {{ ($uraianTugas->kode_jabatan ?: $jabatan->kode_jabatan) ?: '-' }}
                </td>
            </tr>

            <!-- 3. Unit Kerja -->
            <tr>
                <td class="font-bold align-top py-1">3.</td>
                <td class="font-bold align-top py-1 uppercase">UNIT KERJA</td>
                <td class="align-top py-1">:</td>
                <td class="align-top py-1"></td>
            </tr>
            <tr>
                <td></td>
                <td colspan="3" class="pl-4 py-0.5">
                    <table class="w-full text-xs" style="border-collapse: collapse;">
                        <tbody>
                            <tr>
                                <td class="w-6 align-top py-0.5">a.</td>
                                <td class="w-44 align-top py-0.5 text-slate-700">JPT Utama</td>
                                <td class="w-3 align-top py-0.5">:</td>
                                <td class="align-top py-0.5 text-slate-900 break-words">{{ $uraianTugas->jpt_utama ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="align-top py-0.5">b.</td>
                                <td class="align-top py-0.5 text-slate-700">JPT Madya</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5 text-slate-900 break-words">{{ $uraianTugas->jpt_madya ?: 'Direktur Jenderal Badilag MA-RI' }}</td>
                            </tr>
                            <tr>
                                <td class="align-top py-0.5">c.</td>
                                <td class="align-top py-0.5 text-slate-700">JPT Pratama</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5 text-slate-900 break-words">{{ $uraianTugas->jpt_pratama ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="align-top py-0.5">d.</td>
                                <td class="align-top py-0.5 text-slate-700">Administrator</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5 text-slate-900 break-words">{{ $uraianTugas->administrator ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="align-top py-0.5">e.</td>
                                <td class="align-top py-0.5 text-slate-700">Pengawas</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5 text-slate-900 break-words">{{ $uraianTugas->pengawas ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="align-top py-0.5">f.</td>
                                <td class="align-top py-0.5 text-slate-700">Pelaksana</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5 text-slate-900 break-words">{{ $uraianTugas->pelaksana ?: '-' }}</td>
                            </tr>
                            <tr>
                                <td class="align-top py-0.5">g.</td>
                                <td class="align-top py-0.5 text-slate-700">Jabatan Fungsional</td>
                                <td class="align-top py-0.5">:</td>
                                <td class="align-top py-0.5 text-slate-900 break-words">{{ $uraianTugas->fungsional ?: '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</div>


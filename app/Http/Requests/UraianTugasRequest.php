<?php

namespace App\Http\Requests;

use App\Models\Jabatan;
use App\Models\UraianTugas;
use App\Models\TugasPokok;
use App\Models\BahanKerja;
use App\Models\PerangkatKerja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UraianTugasRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna memiliki izin untuk membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Sanitasi dan normalisasi data masukan sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $input = $this->all();

        // Abaikan parameter jabatan_id atau uraian_tugas_id dari body (karena otoritas murni dari rute)
        unset($input['jabatan_id'], $input['uraian_tugas_id']);

        // Bersihkan spasi string utama header
        foreach ([
            'kode_jabatan', 'jpt_utama', 'jpt_madya', 'jpt_pratama',
            'administrator', 'pengawas', 'pelaksana', 'fungsional',
            'ikhtisar', 'pendidikan_formal'
        ] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = trim($input[$field]);
            }
        }

        // Filter list dinamis pendidikan_pelatihan & pengalaman_kerja (buang item kosong)
        if (!empty($input['pendidikan_pelatihan_json']) && is_string($input['pendidikan_pelatihan_json'])) {
            $input['pendidikan_pelatihan'] = json_decode($input['pendidikan_pelatihan_json'], true) ?? [];
        }
        if (isset($input['pendidikan_pelatihan']) && is_array($input['pendidikan_pelatihan'])) {
            $cleanedDiklat = [];
            foreach ($input['pendidikan_pelatihan'] as $item) {
                $trimmed = trim((string)$item);
                if ($trimmed !== '') {
                    $cleanedDiklat[] = $trimmed;
                }
            }
            $input['pendidikan_pelatihan'] = $cleanedDiklat;
        }

        if (!empty($input['pengalaman_kerja_json']) && is_string($input['pengalaman_kerja_json'])) {
            $input['pengalaman_kerja'] = json_decode($input['pengalaman_kerja_json'], true) ?? [];
        }
        if (isset($input['pengalaman_kerja']) && is_array($input['pengalaman_kerja'])) {
            $cleanedPengalaman = [];
            foreach ($input['pengalaman_kerja'] as $item) {
                $trimmed = trim((string)$item);
                if ($trimmed !== '') {
                    $cleanedPengalaman[] = $trimmed;
                }
            }
            $input['pengalaman_kerja'] = $cleanedPengalaman;
        }

        // 1. Tanggung Jawab (Bagian 10)
        $hasTjArray = isset($input['tanggung_jawab']) && is_array($input['tanggung_jawab']);
        $hasTjJson = !empty($input['tanggung_jawab_json']) && is_string($input['tanggung_jawab_json']);
        if ($hasTjArray && $hasTjJson) {
            $fromArray = array_values(array_filter(array_map('trim', $input['tanggung_jawab']), fn($x) => $x !== ''));
            $fromJson = array_values(array_filter(array_map('trim', (array)(json_decode($input['tanggung_jawab_json'], true) ?? [])), fn($x) => $x !== ''));
            if ($fromArray !== $fromJson) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'tanggung_jawab' => 'Terdapat inkonsistensi data antara input array dan JSON tanggung jawab. Simpan dibatalkan.'
                ]);
            }
            $input['tanggung_jawab'] = $fromJson;
        } elseif ($hasTjJson) {
            $input['tanggung_jawab'] = array_values(array_filter(array_map('trim', (array)(json_decode($input['tanggung_jawab_json'], true) ?? [])), fn($x) => $x !== ''));
        } elseif ($hasTjArray) {
            $input['tanggung_jawab'] = array_values(array_filter(array_map('trim', $input['tanggung_jawab']), fn($x) => $x !== ''));
        }

        // 2. Wewenang (Bagian 11)
        $hasWwArray = isset($input['wewenang']) && is_array($input['wewenang']);
        $hasWwJson = !empty($input['wewenang_json']) && is_string($input['wewenang_json']);
        if ($hasWwArray && $hasWwJson) {
            $fromArray = array_values(array_filter(array_map('trim', $input['wewenang']), fn($x) => $x !== ''));
            $fromJson = array_values(array_filter(array_map('trim', (array)(json_decode($input['wewenang_json'], true) ?? [])), fn($x) => $x !== ''));
            if ($fromArray !== $fromJson) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'wewenang' => 'Terdapat inkonsistensi data antara input array dan JSON wewenang. Simpan dibatalkan.'
                ]);
            }
            $input['wewenang'] = $fromJson;
        } elseif ($hasWwJson) {
            $input['wewenang'] = array_values(array_filter(array_map('trim', (array)(json_decode($input['wewenang_json'], true) ?? [])), fn($x) => $x !== ''));
        } elseif ($hasWwArray) {
            $input['wewenang'] = array_values(array_filter(array_map('trim', $input['wewenang']), fn($x) => $x !== ''));
        }

        // 3. Normalisasi Bahan Kerja (Bagian 8)
        $hasBkArray = isset($input['bahan']) && is_array($input['bahan']);
        $hasBkJson = !empty($input['bahan_json']) && is_string($input['bahan_json']);
        if ($hasBkArray && $hasBkJson) {
            $normArray = $this->normalizeBahanOrPerangkat($input['bahan']);
            $normJson = $this->normalizeBahanOrPerangkat((array)(json_decode($input['bahan_json'], true) ?? []));
            if (json_encode($normArray) !== json_encode($normJson)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'bahan' => 'Terdapat inkonsistensi data antara input array dan JSON bahan kerja. Simpan dibatalkan.'
                ]);
            }
            $input['bahan'] = $normJson;
        } elseif ($hasBkJson) {
            $input['bahan'] = $this->normalizeBahanOrPerangkat((array)(json_decode($input['bahan_json'], true) ?? []));
        } elseif ($hasBkArray) {
            $input['bahan'] = $this->normalizeBahanOrPerangkat($input['bahan']);
        }

        // 4. Normalisasi Perangkat Kerja (Bagian 9)
        $hasPkArray = isset($input['perangkat']) && is_array($input['perangkat']);
        $hasPkJson = !empty($input['perangkat_json']) && is_string($input['perangkat_json']);
        if ($hasPkArray && $hasPkJson) {
            $normArray = $this->normalizeBahanOrPerangkat($input['perangkat']);
            $normJson = $this->normalizeBahanOrPerangkat((array)(json_decode($input['perangkat_json'], true) ?? []));
            if (json_encode($normArray) !== json_encode($normJson)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'perangkat' => 'Terdapat inkonsistensi data antara input array dan JSON perangkat kerja. Simpan dibatalkan.'
                ]);
            }
            $input['perangkat'] = $normJson;
        } elseif ($hasPkJson) {
            $input['perangkat'] = $this->normalizeBahanOrPerangkat((array)(json_decode($input['perangkat_json'], true) ?? []));
        } elseif ($hasPkArray) {
            $input['perangkat'] = $this->normalizeBahanOrPerangkat($input['perangkat']);
        }

        // 5. Sanitasi array tugas pokok & pastikan client_key terisi
        if (isset($input['tugas']) && is_array($input['tugas'])) {
            $clientKeys = $input['tugas_client_key'] ?? [];
            $tugasIds = $input['tugas_id'] ?? [];
            foreach ($input['tugas'] as $idx => $val) {
                if (is_string($val)) {
                    $input['tugas'][$idx] = trim($val);
                }
                if (!isset($clientKeys[$idx]) || trim((string)$clientKeys[$idx]) === '') {
                    $clientKeys[$idx] = !empty($tugasIds[$idx]) ? (string)$tugasIds[$idx] : ('tmp-' . ($idx + 1));
                } else {
                    $clientKeys[$idx] = trim((string)$clientKeys[$idx]);
                }
            }
            $input['tugas_client_key'] = $clientKeys;
        }

        // 6. Sanitasi array hasil kerja
        if (!empty($input['hasil_kerja_json']) && is_string($input['hasil_kerja_json'])) {
            $hkDecoded = json_decode($input['hasil_kerja_json'], true);
            if (is_array($hkDecoded)) {
                $input['hasil_kerja_id'] = array_column($hkDecoded, 'id');
                $input['hasil_kerja_text'] = array_column($hkDecoded, 'hasil_kerja');
                $input['satuan_hasil_kerja'] = array_column($hkDecoded, 'satuan_hasil');
            }
        }
        if (isset($input['hasil_kerja_text']) && is_array($input['hasil_kerja_text'])) {
            foreach ($input['hasil_kerja_text'] as $idx => $val) {
                if (is_string($val)) {
                    $input['hasil_kerja_text'][$idx] = trim($val);
                }
            }
        }

        // 7. Bagian 12: Korelasi Jabatan (korelasi_json)
        if (isset($input['korelasi_json'])) {
            if (is_string($input['korelasi_json']) && trim($input['korelasi_json']) !== '') {
                $decoded = json_decode($input['korelasi_json'], true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    $input['korelasi_json_error'] = 'Format JSON korelasi jabatan tidak valid.';
                    $input['korelasi_jabatan'] = [];
                } else {
                    $cleanedKorelasi = [];
                    foreach ($decoded as $item) {
                        if (is_array($item)) {
                            $jbt = trim((string)($item['jabatan'] ?? ''));
                            $uk = trim((string)($item['unit_kerja'] ?? ''));
                            $dh = trim((string)($item['dalam_hal'] ?? ''));
                            if ($jbt !== '' || $uk !== '' || $dh !== '') {
                                $cleanedKorelasi[] = [
                                    'jabatan' => $jbt,
                                    'unit_kerja' => $uk,
                                    'dalam_hal' => $dh,
                                ];
                            }
                        }
                    }
                    $input['korelasi_jabatan'] = array_values($cleanedKorelasi);
                }
            } else {
                $input['korelasi_jabatan'] = [];
            }
        }

        // 8. Bagian 13: Kondisi Lingkungan Kerja (lingkungan_json)
        if (isset($input['lingkungan_json'])) {
            if (is_string($input['lingkungan_json']) && trim($input['lingkungan_json']) !== '') {
                $decoded = json_decode($input['lingkungan_json'], true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    $input['lingkungan_json_error'] = 'Format JSON kondisi lingkungan kerja tidak valid.';
                    $input['lingkungan_kerja'] = null;
                } else {
                    $input['lingkungan_raw_keys'] = array_keys($decoded);
                    $cleanedLing = [];
                    foreach ($decoded as $k => $v) {
                        $cleanedLing[trim((string)$k)] = trim((string)$v);
                    }
                    $input['lingkungan_kerja'] = $cleanedLing;
                }
            } else {
                $input['lingkungan_kerja'] = null;
            }
        }

        // 9. Bagian 14: Risiko Bahaya (risiko_json)
        if (isset($input['risiko_json'])) {
            if (is_string($input['risiko_json']) && trim($input['risiko_json']) !== '') {
                $decoded = json_decode($input['risiko_json'], true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    $input['risiko_json_error'] = 'Format JSON risiko bahaya tidak valid.';
                    $input['risiko_bahaya'] = [];
                } else {
                    $cleanedRisiko = [];
                    foreach ($decoded as $item) {
                        if (is_array($item)) {
                            $bh = trim((string)($item['bahaya'] ?? ''));
                            $py = trim((string)($item['penyebab'] ?? ''));
                            if ($bh !== '' || $py !== '') {
                                $cleanedRisiko[] = [
                                    'bahaya' => $bh,
                                    'penyebab' => $py,
                                ];
                            }
                        }
                    }
                    $input['risiko_bahaya'] = array_values($cleanedRisiko);
                }
            } else {
                $input['risiko_bahaya'] = [];
            }
        }

        // 10. Bagian 15: Syarat Jabatan Lain (syarat_json)
        if (isset($input['syarat_json'])) {
            if (is_string($input['syarat_json']) && trim($input['syarat_json']) !== '') {
                $decoded = json_decode($input['syarat_json'], true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    $input['syarat_json_error'] = 'Format JSON syarat jabatan lain tidak valid.';
                } else {
                    $input['keterampilan_kerja'] = isset($decoded['keterampilan_kerja']) && trim((string)$decoded['keterampilan_kerja']) !== ''
                        ? trim((string)$decoded['keterampilan_kerja']) 
                        : null;
                    $input['upaya_fisik'] = isset($decoded['upaya_fisik']) && trim((string)$decoded['upaya_fisik']) !== ''
                        ? trim((string)$decoded['upaya_fisik']) 
                        : null;

                    $input['bakat_kerja'] = isset($decoded['bakat']) && is_array($decoded['bakat'])
                        ? array_values(array_filter(array_map('trim', $decoded['bakat']), fn($x) => $x !== ''))
                        : [];
                    $input['temperamen_kerja'] = isset($decoded['temperamen']) && is_array($decoded['temperamen'])
                        ? array_values(array_filter(array_map('trim', $decoded['temperamen']), fn($x) => $x !== ''))
                        : [];
                    $input['minat_kerja'] = isset($decoded['minat']) && is_array($decoded['minat'])
                        ? array_values(array_filter(array_map('trim', $decoded['minat']), fn($x) => $x !== ''))
                        : [];
                    $input['fungsi_data'] = isset($decoded['fungsi_data']) && is_array($decoded['fungsi_data'])
                        ? array_values(array_filter(array_map('trim', $decoded['fungsi_data']), fn($x) => $x !== ''))
                        : [];
                    $input['fungsi_orang'] = isset($decoded['fungsi_orang']) && is_array($decoded['fungsi_orang'])
                        ? array_values(array_filter(array_map('trim', $decoded['fungsi_orang']), fn($x) => $x !== ''))
                        : [];

                    if (isset($decoded['kondisi_fisik']) && is_array($decoded['kondisi_fisik'])) {
                        $cleanKf = [];
                        foreach ($decoded['kondisi_fisik'] as $k => $v) {
                            $cleanKf[trim((string)$k)] = trim((string)$v);
                        }
                        $input['kondisi_fisik'] = $cleanKf;
                    } else {
                        $input['kondisi_fisik'] = null;
                    }
                }
            }
        }

        // 11. Bagian 16, 17, dan Penutup
        foreach (['prestasi_kerja', 'penutup_tempat', 'penutup_bulan_tahun', 'penandatangan_jabatan', 'penandatangan_nama', 'penandatangan_nip'] as $f) {
            if (isset($input[$f]) && is_string($input[$f])) {
                $trimmed = trim($input[$f]);
                $input[$f] = $trimmed !== '' ? $trimmed : null;
            }
        }
        if (isset($input['kelas_jabatan'])) {
            if ($input['kelas_jabatan'] === '' || $input['kelas_jabatan'] === null) {
                $input['kelas_jabatan'] = null;
            } elseif (is_numeric($input['kelas_jabatan'])) {
                $input['kelas_jabatan'] = (int)$input['kelas_jabatan'];
            }
        }

        $this->replace($input);
    }

    /**
     * Aturan validasi yang berlaku untuk permintaan ini.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isLengkap = $this->input('status') === 'lengkap';

        $rules = [
            'form_end' => 'required',
            'status' => 'required|in:draft,lengkap',
            'updated_at_check' => 'nullable|string',
            'kode_jabatan' => 'nullable|string|max:50',
            'jpt_utama' => 'nullable|string|max:255',
            'jpt_madya' => 'nullable|string|max:255',
            'jpt_pratama' => 'nullable|string|max:255',
            'administrator' => 'nullable|string|max:255',
            'pengawas' => 'nullable|string|max:255',
            'pelaksana' => 'nullable|string|max:255',
            'fungsional' => 'nullable|string|max:255',
            'pendidikan_pelatihan' => 'nullable|array|max:30',
            'pendidikan_pelatihan.*' => 'nullable|string|max:500',
            'pengalaman_kerja' => 'nullable|array|max:30',
            'pengalaman_kerja.*' => 'nullable|string|max:500',

            // Array Tugas Pokok (Maksimal 100 baris)
            'tugas_id' => 'nullable|array',
            'tugas_id.*' => 'nullable|integer',
            'tugas_client_key' => 'nullable|array',
            'tugas_client_key.*' => ['nullable', 'string', 'regex:/^(\d+|tmp-\d+)$/'],
            'kelompok' => 'nullable|array',
            'kelompok.*' => 'nullable|string|max:255',
            'tugas' => 'nullable|array|max:100',
            'satuan_hasil' => 'nullable|array',
            'jumlah_hasil' => 'nullable|array',
            'waktu_jam' => 'nullable|array',

            // Array Hasil Kerja (Maksimal 50 baris)
            'hasil_kerja_id' => 'nullable|array',
            'hasil_kerja_id.*' => 'nullable|integer',
            'hasil_kerja_text' => 'nullable|array|max:50',
            'satuan_hasil_kerja' => 'nullable|array',

            // Bagian 8 & 9 (Bahan & Perangkat Kerja)
            'bahan' => 'nullable|array|max:50',
            'perangkat' => 'nullable|array|max:50',

            // Bagian 10 & 11 (Tanggung Jawab & Wewenang)
            'tanggung_jawab' => 'nullable|array|max:30',
            'wewenang' => 'nullable|array|max:30',

            // Bagian 12 - 17 & Penutup
            'prestasi_kerja' => 'nullable|string|max:255',
            'kelas_jabatan' => 'nullable|integer|between:1,30',
            'penutup_tempat' => 'nullable|string|max:100',
            'penutup_bulan_tahun' => 'nullable|string|max:50',
            'penandatangan_jabatan' => 'nullable|string|max:255',
            'penandatangan_nama' => 'nullable|string|max:255',
            'penandatangan_nip' => 'nullable|string|max:50',
            'keterampilan_kerja' => 'nullable|string|max:3000',
            'upaya_fisik' => 'nullable|string|max:3000',
        ];

        if ($isLengkap) {
            $rules['ikhtisar'] = 'required|string';
            $rules['pendidikan_formal'] = 'required|string|max:1000';
            $rules['waktu_efektif'] = 'required|numeric|gt:0';

            $rules['tugas'] = 'required|array|min:1|max:100';
            $rules['tugas.*'] = 'required|string|max:2000';
            $rules['satuan_hasil.*'] = 'required|string|max:100';
            $rules['jumlah_hasil.*'] = 'required|numeric|gt:0';
            $rules['waktu_jam.*'] = 'required|numeric|gt:0';

            $rules['hasil_kerja_text'] = 'required|array|min:1|max:50';
            $rules['hasil_kerja_text.*'] = 'required|string|max:1000';
            $rules['satuan_hasil_kerja.*'] = 'required|string|max:100';

            $rules['bahan'] = 'required|array|min:1|max:50';
            $rules['perangkat'] = 'required|array|min:1|max:50';
            $rules['tanggung_jawab'] = 'required|array|min:1|max:30';
            $rules['wewenang'] = 'required|array|min:1|max:30';

            $rules['prestasi_kerja'] = 'required|string|max:255';
            $rules['kelas_jabatan'] = 'required|integer|between:1,30';
            $rules['penutup_tempat'] = 'required|string|max:100';
            $rules['penutup_bulan_tahun'] = 'required|string|max:50';
            $rules['penandatangan_jabatan'] = 'required|string|max:255';
            $rules['penandatangan_nama'] = 'required|string|max:255';
            $rules['keterampilan_kerja'] = 'required|string|max:3000';
            $rules['upaya_fisik'] = 'required|string|max:3000';
        } else {
            $rules['ikhtisar'] = 'nullable|string';
            $rules['pendidikan_formal'] = 'nullable|string|max:1000';
            $rules['waktu_efektif'] = 'nullable|numeric|gt:0';

            $rules['tugas.*'] = 'nullable|string|max:2000';
            $rules['satuan_hasil.*'] = 'nullable|string|max:100';
            $rules['jumlah_hasil.*'] = 'nullable|numeric|min:0';
            $rules['waktu_jam.*'] = 'nullable|numeric|min:0';

            $rules['hasil_kerja_text.*'] = 'nullable|string|max:1000';
            $rules['satuan_hasil_kerja.*'] = 'nullable|string|max:100';
        }

        return $rules;
    }

    /**
     * Validasi kustom tambahan untuk integritas kunci, acuan tugas, dan Bagian 12 - 17.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $isLengkap = $this->input('status') === 'lengkap';

            // Otoritas jabatan murni dari Route Model Binding
            $jabatanParam = $this->route('jabatan');
            $jabatanId = $jabatanParam instanceof Jabatan 
                ? $jabatanParam->id 
                : (is_numeric($jabatanParam) ? (int)$jabatanParam : null);

            $tahunDefault = (int)config('uraian_tugas.tahun_default', 2026);
            $currentDoc = $jabatanId ? UraianTugas::where('jabatan_id', $jabatanId)->where('tahun', $tahunDefault)->first() : null;
            $currentDocId = $currentDoc?->id;

            // 1. Verifikasi ID baris tugas pokok yang dikirim (tidak boleh milik dokumen lain)
            $submittedTpIds = array_filter($this->input('tugas_id', []), fn($v) => is_numeric($v) && (int)$v > 0);
            if (!empty($submittedTpIds)) {
                if (!$currentDocId) {
                    $validator->errors()->add('tugas', 'ID tugas pokok tidak valid untuk dokumen baru.');
                } else {
                    $otherDocTpCount = TugasPokok::whereIn('id', $submittedTpIds)
                        ->where('uraian_tugas_id', '!=', $currentDocId)
                        ->count();
                    if ($otherDocTpCount > 0) {
                        $validator->errors()->add('tugas', 'Ditemukan ID tugas pokok yang bukan milik dokumen jabatan ini.');
                    }
                }
            }

            // 2. Kumpulkan semua client_key tugas pokok yang valid dan periksa keunikan tmp-N
            $tugasTexts = $this->input('tugas', []);
            $tugasIds = $this->input('tugas_id', []);
            $tugasClientKeys = $this->input('tugas_client_key', []);
            $validClientKeysMap = [];
            $seenTmpKeys = [];

            foreach ($tugasTexts as $idx => $txt) {
                $cKey = $tugasClientKeys[$idx] ?? null;
                $rowId = isset($tugasIds[$idx]) && is_numeric($tugasIds[$idx]) ? (int)$tugasIds[$idx] : null;

                if ($rowId !== null) {
                    if ($cKey !== null && (string)$cKey !== (string)$rowId) {
                        $validator->errors()->add("tugas_client_key.{$idx}", "Kunci baris tugas pokok ({$cKey}) tidak sesuai dengan ID ({$rowId}).");
                    }
                    $validClientKeysMap[(string)$rowId] = true;
                } elseif ($cKey !== null) {
                    if (isset($seenTmpKeys[$cKey])) {
                        $validator->errors()->add("tugas_client_key.{$idx}", "Kunci sementara '{$cKey}' duplikat dalam kiriman formulir.");
                    }
                    $seenTmpKeys[$cKey] = true;
                    $validClientKeysMap[$cKey] = true;
                }
            }

            // 3. Verifikasi Bahan Kerja (Bagian 8 - Ketik Manual)
            $bahanItems = $this->input('bahan', []);
            if (is_array($bahanItems)) {
                $submittedBkIds = [];
                foreach ($bahanItems as $idx => $b) {
                    $baris = $idx + 1;
                    $nama = trim($b['nama'] ?? '');
                    $penggunaan = trim($b['penggunaan'] ?? '');
                    $bkId = isset($b['id']) && is_numeric($b['id']) ? (int)$b['id'] : null;

                    if ($bkId !== null) {
                        $submittedBkIds[] = $bkId;
                    }

                    if ($isLengkap && $nama === '') {
                        $validator->errors()->add("bahan.{$idx}.nama", "Bahan kerja baris {$baris}: nama bahan tidak boleh kosong untuk simpan lengkap.");
                    }

                    if ($isLengkap && $penggunaan === '') {
                        $validator->errors()->add("bahan.{$idx}.penggunaan", "Bahan kerja baris {$baris}: penggunaan dalam tugas tidak boleh kosong untuk simpan lengkap.");
                    }
                }

                if (!empty($submittedBkIds)) {
                    if (!$currentDocId) {
                        $validator->errors()->add('bahan', 'ID bahan kerja tidak valid untuk dokumen baru.');
                    } else {
                        $foreignBkCount = BahanKerja::whereIn('id', $submittedBkIds)
                            ->where('uraian_tugas_id', '!=', $currentDocId)
                            ->count();
                        if ($foreignBkCount > 0) {
                            $validator->errors()->add('bahan', 'Ditemukan ID bahan kerja yang bukan milik dokumen ini.');
                        }
                    }
                }
            }

            // 4. Verifikasi Perangkat Kerja (Bagian 9 - Ketik Manual)
            $perangkatItems = $this->input('perangkat', []);
            if (is_array($perangkatItems)) {
                $submittedPkIds = [];
                foreach ($perangkatItems as $idx => $p) {
                    $baris = $idx + 1;
                    $nama = trim($p['nama'] ?? '');
                    $penggunaan = trim($p['penggunaan'] ?? '');
                    $pkId = isset($p['id']) && is_numeric($p['id']) ? (int)$p['id'] : null;

                    if ($pkId !== null) {
                        $submittedPkIds[] = $pkId;
                    }

                    if ($isLengkap && $nama === '') {
                        $validator->errors()->add("perangkat.{$idx}.nama", "Perangkat kerja baris {$baris}: nama perangkat tidak boleh kosong untuk simpan lengkap.");
                    }

                    if ($isLengkap && $penggunaan === '') {
                        $validator->errors()->add("perangkat.{$idx}.penggunaan", "Perangkat kerja baris {$baris}: penggunaan dalam tugas tidak boleh kosong untuk simpan lengkap.");
                    }
                }

                if (!empty($submittedPkIds)) {
                    if (!$currentDocId) {
                        $validator->errors()->add('perangkat', 'ID perangkat kerja tidak valid untuk dokumen baru.');
                    } else {
                        $foreignPkCount = PerangkatKerja::whereIn('id', $submittedPkIds)
                            ->where('uraian_tugas_id', '!=', $currentDocId)
                            ->count();
                        if ($foreignPkCount > 0) {
                            $validator->errors()->add('perangkat', 'Ditemukan ID perangkat kerja yang bukan milik dokumen ini.');
                        }
                    }
                }
            }

            // 5. Verifikasi Format JSON Bagian 12 - 15
            if ($this->input('korelasi_json_error')) {
                $validator->errors()->add('korelasi_jabatan', $this->input('korelasi_json_error'));
            }
            if ($this->input('lingkungan_json_error')) {
                $validator->errors()->add('lingkungan_kerja', $this->input('lingkungan_json_error'));
            }
            if ($this->input('risiko_json_error')) {
                $validator->errors()->add('risiko_bahaya', $this->input('risiko_json_error'));
            }
            if ($this->input('syarat_json_error')) {
                $validator->errors()->add('syarat_jabatan', $this->input('syarat_json_error'));
            }

            // 6. Validasi Bagian 12: Korelasi Jabatan
            $korelasi = $this->input('korelasi_jabatan', []);
            if (is_array($korelasi)) {
                if (count($korelasi) > 20) {
                    $validator->errors()->add('korelasi_jabatan', 'Jumlah korelasi jabatan maksimal 20 baris.');
                }
                foreach ($korelasi as $idx => $row) {
                    $baris = $idx + 1;
                    if (mb_strlen($row['jabatan'] ?? '') > 500) {
                        $validator->errors()->add("korelasi.{$idx}.jabatan", "Korelasi baris {$baris}: nama jabatan maksimal 500 karakter.");
                    }
                    if (mb_strlen($row['unit_kerja'] ?? '') > 500) {
                        $validator->errors()->add("korelasi.{$idx}.unit_kerja", "Korelasi baris {$baris}: unit kerja/instansi maksimal 500 karakter.");
                    }
                    if (mb_strlen($row['dalam_hal'] ?? '') > 500) {
                        $validator->errors()->add("korelasi.{$idx}.dalam_hal", "Korelasi baris {$baris}: hal hubungan kerja maksimal 500 karakter.");
                    }
                }
                if ($isLengkap && count($korelasi) < 1) {
                    $validator->errors()->add('korelasi_jabatan', 'Minimal harus ada 1 baris korelasi jabatan untuk simpan lengkap.');
                }
            }

            // 7. Validasi Bagian 13: Kondisi Lingkungan Kerja (Harus TEPAT 9 KUNCI)
            $expectedLingKeys = ['tempat_kerja', 'suhu', 'udara', 'keadaan_ruangan', 'letak', 'penerangan', 'suara', 'keadaan_tempat_kerja', 'getaran'];
            $lingkungan = $this->input('lingkungan_kerja');
            $rawKeys = $this->input('lingkungan_raw_keys');

            if ($rawKeys !== null) {
                if (count($rawKeys) !== 9 || !empty(array_diff($expectedLingKeys, $rawKeys)) || !empty(array_diff($rawKeys, $expectedLingKeys))) {
                    $validator->errors()->add('lingkungan_kerja', 'Kondisi lingkungan kerja harus memiliki tepat 9 aspek yang valid.');
                }
            }

            if (is_array($lingkungan)) {
                foreach ($lingkungan as $k => $v) {
                    if (mb_strlen($v) > 500) {
                        $validator->errors()->add("lingkungan.{$k}", "Aspek lingkungan '{$k}' maksimal 500 karakter.");
                    }
                }
                if ($isLengkap) {
                    foreach ($expectedLingKeys as $k) {
                        if (!isset($lingkungan[$k]) || trim($lingkungan[$k]) === '') {
                            $validator->errors()->add('lingkungan_kerja', 'Seluruh 9 aspek kondisi lingkungan kerja wajib diisi untuk simpan lengkap.');
                            break;
                        }
                    }
                }
            } elseif ($isLengkap) {
                $validator->errors()->add('lingkungan_kerja', 'Seluruh 9 aspek kondisi lingkungan kerja wajib diisi untuk simpan lengkap.');
            }

            // 8. Validasi Bagian 14: Risiko Bahaya
            $risiko = $this->input('risiko_bahaya', []);
            if (is_array($risiko)) {
                if (count($risiko) > 20) {
                    $validator->errors()->add('risiko_bahaya', 'Jumlah risiko bahaya maksimal 20 baris.');
                }
                foreach ($risiko as $idx => $row) {
                    $baris = $idx + 1;
                    if (mb_strlen($row['bahaya'] ?? '') > 500) {
                        $validator->errors()->add("risiko.{$idx}.bahaya", "Risiko bahaya baris {$baris}: nama bahaya fisik/mental maksimal 500 karakter.");
                    }
                    if (mb_strlen($row['penyebab'] ?? '') > 500) {
                        $validator->errors()->add("risiko.{$idx}.penyebab", "Risiko bahaya baris {$baris}: penyebab maksimal 500 karakter.");
                    }
                }
                if ($isLengkap && count($risiko) < 1) {
                    $validator->errors()->add('risiko_bahaya', 'Minimal harus ada 1 baris risiko bahaya untuk simpan lengkap.');
                }
            }

            // 9. Validasi Bagian 15: Syarat Jabatan Lain (Kamus Kode Standar)
            $validBakat = array_keys(config('uraian_tugas.kamus.bakat_kerja', []));
            $validTemperamen = array_keys(config('uraian_tugas.kamus.temperamen_kerja', []));
            $validMinat = array_keys(config('uraian_tugas.kamus.minat_kerja', []));
            $validFungsiData = array_keys(config('uraian_tugas.kamus.fungsi_data', []));
            $validFungsiOrang = array_keys(config('uraian_tugas.kamus.fungsi_orang', []));
            $expectedKfKeys = ['jenis_kelamin', 'umur', 'tinggi_badan', 'berat_badan', 'postur_badan', 'penampilan'];

            $bakat = $this->input('bakat_kerja', []);
            if (is_array($bakat)) {
                foreach ($bakat as $b) {
                    if (!in_array($b, $validBakat, true)) {
                        $validator->errors()->add('bakat_kerja', "Kode bakat kerja '{$b}' tidak dikenal.");
                    }
                }
                if ($isLengkap && empty($bakat)) {
                    $validator->errors()->add('bakat_kerja', 'Minimal harus memilih 1 bakat kerja untuk simpan lengkap.');
                }
            }

            $temperamen = $this->input('temperamen_kerja', []);
            if (is_array($temperamen)) {
                foreach ($temperamen as $t) {
                    if (!in_array($t, $validTemperamen, true)) {
                        $validator->errors()->add('temperamen_kerja', "Kode temperamen kerja '{$t}' tidak dikenal.");
                    }
                }
                if ($isLengkap && empty($temperamen)) {
                    $validator->errors()->add('temperamen_kerja', 'Minimal harus memilih 1 temperamen kerja untuk simpan lengkap.');
                }
            }

            $minat = $this->input('minat_kerja', []);
            if (is_array($minat)) {
                foreach ($minat as $m) {
                    if (!in_array($m, $validMinat, true)) {
                        $validator->errors()->add('minat_kerja', "Kode minat kerja '{$m}' tidak dikenal.");
                    }
                }
                if ($isLengkap && empty($minat)) {
                    $validator->errors()->add('minat_kerja', 'Minimal harus memilih 1 minat kerja untuk simpan lengkap.');
                }
            }

            $fungsiData = $this->input('fungsi_data', []);
            if (is_array($fungsiData)) {
                foreach ($fungsiData as $fd) {
                    if (!in_array($fd, $validFungsiData, true)) {
                        $validator->errors()->add('fungsi_data', "Kode fungsi data '{$fd}' tidak dikenal.");
                    }
                }
                if ($isLengkap && empty($fungsiData)) {
                    $validator->errors()->add('fungsi_data', 'Minimal harus memilih 1 fungsi pekerjaan terhadap data untuk simpan lengkap.');
                }
            }

            $fungsiOrang = $this->input('fungsi_orang', []);
            if (is_array($fungsiOrang)) {
                foreach ($fungsiOrang as $fo) {
                    if (!in_array($fo, $validFungsiOrang, true)) {
                        $validator->errors()->add('fungsi_orang', "Kode fungsi orang '{$fo}' tidak dikenal.");
                    }
                }
                if ($isLengkap && empty($fungsiOrang)) {
                    $validator->errors()->add('fungsi_orang', 'Minimal harus memilih 1 fungsi pekerjaan terhadap orang untuk simpan lengkap.');
                }
            }

            $kondisiFisik = $this->input('kondisi_fisik');
            if (is_array($kondisiFisik)) {
                $kfKeys = array_keys($kondisiFisik);
                if (!empty(array_diff($kfKeys, $expectedKfKeys))) {
                    $validator->errors()->add('kondisi_fisik', 'Terdapat komponen kondisi fisik yang tidak dikenal.');
                }
                foreach ($kondisiFisik as $k => $v) {
                    if (mb_strlen($v) > 500) {
                        $validator->errors()->add("kondisi_fisik.{$k}", "Komponen kondisi fisik '{$k}' maksimal 500 karakter.");
                    }
                }
                if ($isLengkap) {
                    foreach ($expectedKfKeys as $k) {
                        if (!isset($kondisiFisik[$k]) || trim($kondisiFisik[$k]) === '') {
                            $validator->errors()->add('kondisi_fisik', 'Seluruh 6 komponen kondisi fisik wajib diisi untuk simpan lengkap.');
                            break;
                        }
                    }
                }
            } elseif ($isLengkap) {
                $validator->errors()->add('kondisi_fisik', 'Seluruh 6 komponen kondisi fisik wajib diisi untuk simpan lengkap.');
            }

            // 10. Validasi Lengkap untuk Bagian 15 Keterampilan & Upaya Fisik
            if ($isLengkap) {
                if (!$this->filled('keterampilan_kerja')) {
                    $validator->errors()->add('keterampilan_kerja', 'Keterampilan kerja wajib diisi untuk simpan lengkap.');
                }
                if (!$this->filled('upaya_fisik')) {
                    $validator->errors()->add('upaya_fisik', 'Upaya fisik wajib diisi untuk simpan lengkap.');
                }
                if (!$this->filled('prestasi_kerja')) {
                    $validator->errors()->add('prestasi_kerja', 'Prestasi kerja yang diharapkan wajib diisi untuk simpan lengkap.');
                }
                if ($this->input('kelas_jabatan') === null || $this->input('kelas_jabatan') === '') {
                    $validator->errors()->add('kelas_jabatan', 'Kelas jabatan wajib diisi untuk simpan lengkap.');
                }
                if (!$this->filled('penutup_tempat')) {
                    $validator->errors()->add('penutup_tempat', 'Tempat penandatanganan formulir wajib diisi untuk simpan lengkap.');
                }
                if (!$this->filled('penutup_bulan_tahun')) {
                    $validator->errors()->add('penutup_bulan_tahun', 'Bulan dan tahun penandatanganan formulir wajib diisi untuk simpan lengkap.');
                }
                if (!$this->filled('penandatangan_jabatan')) {
                    $validator->errors()->add('penandatangan_jabatan', 'Jabatan penandatangan formulir wajib diisi untuk simpan lengkap.');
                }
                if (!$this->filled('penandatangan_nama')) {
                    $validator->errors()->add('penandatangan_nama', 'Nama penandatangan formulir wajib diisi untuk simpan lengkap.');
                }
            }
        });
    }

    /**
     * Pesan kesalahan khusus dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'form_end.required' => 'Data formulir terpotong karena terlalu besar, simpan dibatalkan.',
            'status.required' => 'Status penyimpanan harus dipilih.',
            'ikhtisar.required' => 'Ikhtisar jabatan wajib diisi untuk simpan lengkap.',
            'pendidikan_formal.required' => 'Kualifikasi pendidikan formal wajib diisi untuk simpan lengkap.',
            'waktu_efektif.required' => 'Jam kerja efektif tahunan wajib diisi.',
            'waktu_efektif.gt' => 'Jam kerja efektif harus berupa angka positif lebih dari 0.',

            'tugas.required' => 'Minimal harus ada 1 butir tugas pokok yang diisi.',
            'tugas.min' => 'Minimal harus ada 1 butir tugas pokok yang diisi.',
            'tugas.max' => 'Jumlah tugas pokok maksimal 100 butir.',
            'tugas.*.required' => 'Uraian tugas pokok tidak boleh kosong.',
            'jumlah_hasil.*.required' => 'Jumlah hasil tugas pokok harus diisi.',
            'jumlah_hasil.*.gt' => 'Jumlah hasil tugas pokok harus lebih dari 0.',
            'waktu_jam.*.required' => 'Waktu penyelesaian tugas pokok harus diisi.',
            'waktu_jam.*.gt' => 'Waktu penyelesaian tugas pokok harus lebih dari 0.',

            'hasil_kerja_text.required' => 'Minimal harus ada 1 butir hasil kerja yang diisi untuk simpan lengkap.',
            'hasil_kerja_text.min' => 'Minimal harus ada 1 butir hasil kerja yang diisi untuk simpan lengkap.',
            'hasil_kerja_text.max' => 'Jumlah butir hasil kerja maksimal 50 baris.',
            'hasil_kerja_text.*.required' => 'Deskripsi hasil kerja tidak boleh kosong untuk simpan lengkap.',

            'bahan.required' => 'Minimal harus ada 1 butir bahan kerja untuk simpan lengkap.',
            'bahan.min' => 'Minimal harus ada 1 butir bahan kerja untuk simpan lengkap.',
            'bahan.max' => 'Jumlah bahan kerja maksimal 50 baris.',
            'bahan.*.nama.required' => 'Nama bahan kerja tidak boleh kosong untuk simpan lengkap.',
            'bahan.*.nama.max' => 'Nama bahan kerja maksimal 500 karakter.',

            'perangkat.required' => 'Minimal harus ada 1 butir perangkat kerja untuk simpan lengkap.',
            'perangkat.min' => 'Minimal harus ada 1 butir perangkat kerja untuk simpan lengkap.',
            'perangkat.max' => 'Jumlah perangkat kerja maksimal 50 baris.',
            'perangkat.*.nama.required' => 'Nama perangkat kerja tidak boleh kosong untuk simpan lengkap.',
            'perangkat.*.nama.max' => 'Nama perangkat kerja maksimal 500 karakter.',

            'tanggung_jawab.required' => 'Minimal harus ada 1 butir tanggung jawab untuk simpan lengkap.',
            'tanggung_jawab.min' => 'Minimal harus ada 1 butir tanggung jawab untuk simpan lengkap.',
            'tanggung_jawab.max' => 'Jumlah tanggung jawab maksimal 30 butir.',
            'tanggung_jawab.*.required' => 'Tanggung jawab tidak boleh kosong untuk simpan lengkap.',
            'tanggung_jawab.*.max' => 'Butir tanggung jawab maksimal 1000 karakter.',

            'wewenang.required' => 'Minimal harus ada 1 butir wewenang untuk simpan lengkap.',
            'wewenang.min' => 'Minimal harus ada 1 butir wewenang untuk simpan lengkap.',
            'wewenang.max' => 'Jumlah wewenang maksimal 30 butir.',
            'wewenang.*.required' => 'Wewenang tidak boleh kosong untuk simpan lengkap.',
            'wewenang.*.max' => 'Butir wewenang maksimal 1000 karakter.',

            'kelas_jabatan.between' => 'Kelas jabatan harus berupa bilangan bulat antara 1 sampai 30.',
            'kelas_jabatan.integer' => 'Kelas jabatan harus berupa bilangan bulat antara 1 sampai 30.',
            'kelas_jabatan.required' => 'Kelas jabatan wajib diisi untuk simpan lengkap.',
            'keterampilan_kerja.required' => 'Keterampilan kerja wajib diisi untuk simpan lengkap.',
            'upaya_fisik.required' => 'Upaya fisik wajib diisi untuk simpan lengkap.',
            'prestasi_kerja.required' => 'Prestasi kerja yang diharapkan wajib diisi untuk simpan lengkap.',
            'penutup_tempat.required' => 'Tempat penandatanganan formulir wajib diisi untuk simpan lengkap.',
            'penutup_bulan_tahun.required' => 'Bulan dan tahun penandatanganan formulir wajib diisi untuk simpan lengkap.',
            'penandatangan_jabatan.required' => 'Jabatan penandatangan formulir wajib diisi untuk simpan lengkap.',
            'penandatangan_nama.required' => 'Nama penandatangan formulir wajib diisi untuk simpan lengkap.',
        ];
    }

    /**
     * Normalisasi array bahan/perangkat untuk perbandingan konsistensi array vs JSON.
     */
    private function normalizeBahanOrPerangkat(array $items): array
    {
        $res = [];
        foreach ($items as $b) {
            $nama = isset($b['nama']) && is_string($b['nama']) ? trim($b['nama']) : '';
            $penggunaan = isset($b['penggunaan']) && is_string($b['penggunaan']) ? trim($b['penggunaan']) : '';
            $id = isset($b['id']) && is_numeric($b['id']) ? (int)$b['id'] : null;
            $res[] = [
                'id' => $id,
                'nama' => $nama,
                'penggunaan' => $penggunaan,
            ];
        }
        return $res;
    }
}

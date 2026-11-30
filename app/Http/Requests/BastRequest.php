<?php

namespace App\Http\Requests;

use App\Models\BastDokumen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class BastRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Saat tambah minimal satu dokumen wajib. Saat edit boleh tanpa file baru;
        // jumlah akhirnya (dokumen lama - yang dihapus + file baru) dicek di controller.
        $dokumen = $this->isMethod('post') ? 'required' : 'nullable';

        return [
            'customer_ids' => ['required', 'array', 'min:1'],
            'customer_ids.*' => ['integer', 'distinct'],
            'tanggal_serah' => ['required', 'date_format:Y-m-d'],
            'jam_serah' => ['required', 'date_format:H:i'],
            'diterima_oleh' => ['required', 'string', 'max:255'],
            'dokumen' => [$dokumen, 'array', 'max:'.BastDokumen::MAKS_PER_BAST],
            'dokumen.*' => ['file', 'mimes:'.implode(',', BastDokumen::EKSTENSI), 'max:'.BastDokumen::MAKS_UKURAN_KB],
            'hapus_dokumen' => ['nullable', 'array'],
            'hapus_dokumen.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_ids.required' => 'Pilih minimal satu sekolah.',
            'customer_ids.min' => 'Pilih minimal satu sekolah.',
            'tanggal_serah.required' => 'Tanggal diserahkan wajib diisi.',
            'tanggal_serah.date_format' => 'Format tanggal tidak valid.',
            'jam_serah.required' => 'Jam diserahkan wajib diisi.',
            'jam_serah.date_format' => 'Format jam tidak valid (JJ:MM).',
            'diterima_oleh.required' => 'Nama penerima wajib diisi.',
            'diterima_oleh.max' => 'Nama penerima maksimal 255 karakter.',
            'dokumen.required' => 'Dokumen BAST wajib diunggah.',
            'dokumen.array' => 'Dokumen BAST tidak valid. Pilih ulang filenya.',
            'dokumen.max' => 'Maksimal '.BastDokumen::MAKS_PER_BAST.' dokumen per BAST.',
            'dokumen.*.uploaded' => ':attribute gagal diunggah, kemungkinan ukurannya melebihi batas server.',
            'dokumen.*.file' => ':attribute gagal diunggah. Pilih ulang file tersebut.',
            'dokumen.*.mimes' => ':attribute harus berupa PDF, JPG, atau PNG.',
            'dokumen.*.max' => 'Ukuran :attribute maksimal '.(BastDokumen::MAKS_UKURAN_KB / 1024).' MB.',
        ];
    }

    public function attributes(): array
    {
        // Pesan per file menyebut nama file aslinya, bukan "dokumen.0".
        $files = $this->file('dokumen');
        if (! is_array($files)) {
            return [];
        }

        $nama = [];
        foreach ($files as $i => $file) {
            $nama["dokumen.{$i}"] = $file instanceof UploadedFile
                ? $file->getClientOriginalName()
                : 'File ke-'.((int) $i + 1);
        }

        return $nama;
    }
}

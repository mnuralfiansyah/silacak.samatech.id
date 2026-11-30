<?php

namespace App\Imports;

use App\Models\Siswa;
use App\Support\SiswaColumns;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class SiswasImport implements ToCollection, WithHeadingRow
{
    use Importable;

    protected array $errors = [];

    public function collection(Collection $rows)
    {
        $expected = SiswaColumns::headings();

        // Validate headers strictly
        $first = $rows->first();
        if (!$first instanceof Collection && !is_array($first)) {
            throw new \RuntimeException('Template tidak valid. Gunakan file template yang disediakan.');
        }

        $headerKeys = $rows->first() ? array_keys($rows->first()->toArray()) : [];
        if ($headerKeys !== $expected) {
            throw new \RuntimeException('Header kolom tidak sesuai template. Harap unduh template terbaru.');
        }

        foreach ($rows as $index => $row) {
            $data = $row->toArray();
            $payload = $this->mapPayload($data);

            $validator = Validator::make($payload, [
                'nama_lengkap' => ['required','string','max:255'],
                'tanggal_lahir' => ['nullable','date'],
                'ayah_tanggal_lahir' => ['nullable','date'],
                'ibu_tanggal_lahir' => ['nullable','date'],
                'tanggal_lulus' => ['nullable','date'],
                'tahun_masuk' => ['nullable','integer','min:1900','max:2100'],
            ]);

            if ($validator->fails()) {
                $this->errors[] = 'Baris '.($index+2).': '.implode('; ', $validator->errors()->all());
                continue;
            }

            // Upsert by NISN if provided else create
            $query = Siswa::query();
            if (!empty($payload['nisn'])) {
                $siswa = $query->where('nisn', $payload['nisn'])->first();
            } else {
                $siswa = null;
            }

            if ($siswa) {
                $siswa->update($payload);
            } else {
                // ensure 'nama' field also set
                $payload['nama'] = $payload['nama_lengkap'] ?? ($payload['nama'] ?? null);
                Siswa::create($payload);
            }
        }

        if (!empty($this->errors)) {
            throw new \RuntimeException(implode("\n", $this->errors));
        }
    }

    protected function mapPayload(array $row): array
    {
        $dates = ['tanggal_lahir','ayah_tanggal_lahir','ibu_tanggal_lahir','tanggal_lulus'];
        foreach ($dates as $f) {
            if (!empty($row[$f])) {
                try { $row[$f] = Carbon::parse($row[$f])->format('Y-m-d'); } catch (\Throwable) { $row[$f] = null; }
            } else { $row[$f] = null; }
        }

        // Cast numerics
        foreach (['tinggi_badan','berat_badan','tahun_masuk'] as $n) {
            if ($row[$n] === '' || $row[$n] === null) $row[$n] = null;
        }

        // Normalize phone numbers: keep as-is (school policy may vary)

        return Arr::only($row, SiswaColumns::headings());
    }
}


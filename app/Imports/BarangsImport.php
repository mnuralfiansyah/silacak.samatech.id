<?php

namespace App\Imports;

use App\Models\Barang;
use App\Models\SatuanBarang;
use App\Models\BarangVarian;
use App\Support\BarangColumns;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BarangsImport implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    use Importable;

    protected array $errors = [];

    protected int $created = 0;

    protected ?Authenticatable $user;

    public function __construct(?Authenticatable $user = null)
    {
        $this->user = $user;
    }

    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            throw new \RuntimeException('File import tidak memiliki data barang.');
        }

        $expected = BarangColumns::importKeys();
        $headerKeys = array_keys($rows->first()->toArray());

        if ($headerKeys !== $expected) {
            throw new \RuntimeException('Header kolom tidak sesuai template. Harap unduh template barang terbaru.');
        }

        $payloads = $this->validateRows($rows);

        if (!empty($this->errors)) {
            throw new \RuntimeException(implode("\n", $this->errors));
        }

        foreach ($payloads as $payload) {
            $this->saveBarang($payload);
        }
    }

    public function getCreatedCount(): int
    {
        return $this->created;
    }

    protected function validateRows(Collection $rows): array
    {
        $payloads = [];
        $seenBarcodes = [];
        $aturanSatuan = SatuanBarang::aturan();

        foreach ($rows as $index => $row) {
            $data = $this->normalizeRow($row->toArray());

            if ($this->isEmptyRow($data)) {
                continue;
            }

            $rowNumber = $index + 2;
            $validator = Validator::make($data, [
                'barcode' => ['required', 'string', 'max:255'],
                'nama_barang' => ['required', 'string', 'max:255'],
                'satuan' => ['nullable', 'string', 'max:255', $aturanSatuan],
                'deskripsi' => ['nullable', 'string'],
            ], [
                'barcode.required' => 'Barcode wajib diisi.',
                'nama_barang.required' => 'Nama barang wajib diisi.',
            ]);

            if ($validator->fails()) {
                $this->errors[] = 'Baris ' . $rowNumber . ': ' . implode('; ', $validator->errors()->all());
                continue;
            }

            if (isset($seenBarcodes[$data['barcode']])) {
                $this->errors[] = 'Baris ' . $rowNumber . ': Barcode duplikat dengan baris ' . $seenBarcodes[$data['barcode']] . '.';
                continue;
            }

            $seenBarcodes[$data['barcode']] = $rowNumber;
            $payloads[] = [
                'row_number' => $rowNumber,
                'barcode' => $data['barcode'],
                'nama_barang' => $data['nama_barang'],
                'satuan' => $data['satuan'] ?: null,
                'deskripsi' => $data['deskripsi'] ?: null,
            ];
        }

        if (empty($payloads) && empty($this->errors)) {
            $this->errors[] = 'File import tidak memiliki data barang.';
        }

        $this->validateBarcodeConflicts($payloads);

        return $payloads;
    }

    protected function validateBarcodeConflicts(array $payloads): void
    {
        if (empty($payloads)) {
            return;
        }

        $barcodes = array_column($payloads, 'barcode');

        $variantBarcodes = BarangVarian::query()
            ->whereIn('barcode_varian', $barcodes)
            ->pluck('barcode_varian')
            ->map(fn ($barcode) => strtoupper(trim((string) $barcode)))
            ->all();

        $existingBarangs = Barang::query()
            ->where(function ($query) use ($barcodes) {
                $query->whereIn('barcode_barang', $barcodes)
                    ->orWhereIn('kode_barang', $barcodes);
            })
            ->get(['barcode_barang', 'kode_barang']);

        foreach ($payloads as $payload) {
            $isExisting = $existingBarangs->contains(function ($barang) use ($payload) {
                return strtoupper(trim((string) $barang->barcode_barang)) === $payload['barcode']
                    || strtoupper(trim((string) $barang->kode_barang)) === $payload['barcode'];
            });

            if ($isExisting) {
                $this->errors[] = 'Baris ' . $payload['row_number'] . ': Kode barang/barcode "' . $payload['barcode'] . '" sudah digunakan.';
            }
        }

        foreach ($payloads as $payload) {
            if (in_array($payload['barcode'], $variantBarcodes, true)) {
                $this->errors[] = 'Baris ' . $payload['row_number'] . ': Barcode bentrok dengan barcode varian yang sudah ada.';
            }
        }
    }

    protected function saveBarang(array $payload): void
    {
        $barang = Barang::query()
            ->where(function ($query) use ($payload) {
                $query->where('barcode_barang', $payload['barcode'])
                    ->orWhere('kode_barang', $payload['barcode']);
            })
            ->first();

        if ($barang) {
            throw new \RuntimeException('Baris ' . $payload['row_number'] . ': Kode barang/barcode "' . $payload['barcode'] . '" sudah digunakan.');
        }

        $barang = new Barang();
        $barang->barcode_barang = $payload['barcode'];
        $barang->kode_barang = $payload['barcode'];
        $barang->nama_barang = $payload['nama_barang'];
        $barang->satuan = $payload['satuan'];
        $barang->deskripsi = $payload['deskripsi'];
        $barang->penyedia_id = $this->user?->penyedia_id ?: null;

        if (Schema::hasColumn('barangs', 'created_by')) {
            $barang->created_by = $this->user?->id;
        }

        $barang->save();
        $this->created++;
    }

    protected function normalizeRow(array $row): array
    {
        return [
            'barcode' => $this->normalizeCode($row['barcode'] ?? null),
            'nama_barang' => $this->nullableString($row['nama_barang'] ?? null),
            'satuan' => $this->nullableString($row['satuan'] ?? null),
            'deskripsi' => $this->nullableString($row['deskripsi'] ?? null),
        ];
    }

    protected function normalizeCode($value): ?string
    {
        $value = $this->nullableString($value);

        return $value === null ? null : strtoupper($value);
    }

    protected function nullableString($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    protected function isEmptyRow(array $row): bool
    {
        foreach (BarangColumns::importKeys() as $key) {
            if (($row[$key] ?? null) !== null) {
                return false;
            }
        }

        return true;
    }
}

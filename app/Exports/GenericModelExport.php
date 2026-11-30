<?php

namespace App\Exports;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class GenericModelExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, Responsable
{
    use Exportable;

    public string $fileName = 'export.xlsx';

    protected string $modelClass;
    protected Request $request;
    protected array $columns;
    protected array $headingsList;
    protected ?\Closure $mapCallback;
    protected ?\Closure $queryCallback = null;
    protected array $withRelations;

    /**
     * @param class-string $modelClass
     * @param array $columns Column names or keys to extract if no custom mapper
     * @param array $headingsList Excel column headings
     * @param string|null $fileName Output filename
     * @param \Closure|null $mapCallback Custom row mapper: function($model): array {}
     * @param array $withRelations Relations to eager load (if mapper needs them)
     */
    public function __construct(
        string $modelClass,
        Request $request,
        array $columns,
        array $headingsList,
        ?string $fileName = null,
        ?\Closure $mapCallback = null,
        array $withRelations = [],
        ?\Closure $queryCallback = null
    ) {
        $this->modelClass = $modelClass;
        $this->request = $request;
        $this->columns = $columns;
        $this->headingsList = $headingsList;
        $this->mapCallback = $mapCallback;
        $this->withRelations = $withRelations;
        $this->queryCallback = $queryCallback;

        if ($fileName) {
            $this->fileName = $fileName;
        }
    }

    public function query()
    {
        /** @var Builder $q */
        if ($this->queryCallback) {
            $q = ($this->queryCallback)();
        } else {
            $q = ($this->modelClass)::query();
        }

        // Optional eager loads
        if (!empty($this->withRelations)) {
            $q->with($this->withRelations);
        }

        // Apply search if model supports `scopeSearch`
        $search = $this->request->get('search');
        if ($search && method_exists(new $this->modelClass, 'scopeSearch')) {
            $q->search($search);
        }

        // Sorting
        $sortBy = $this->request->get('sort_by', 'created_at');
        $sortOrder = $this->request->get('sort_order', 'desc');
        // Let DB handle invalid columns (should be limited by UI options)
        $q->orderBy($sortBy, $sortOrder);

        return $q;
    }

    public function headings(): array
    {
        return $this->headingsList;
    }

    public function map($row): array
    {
        if ($this->mapCallback) {
            return ($this->mapCallback)($row);
        }

        $out = [];
        foreach ($this->columns as $key) {
            $out[] = data_get($row, $key);
        }
        return $out;
    }
}

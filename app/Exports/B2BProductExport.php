<?php

namespace App\Exports;

use App\Models\B2BProduct;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class B2BProductExport implements FromCollection, WithHeadings
{
    public function __construct(
        protected string $userId,
        protected ?object $data = null,
    ) {}

    /**
     * @return Collection<int, B2BProduct>
     */
    public function collection(): Collection
    {
        $query = B2BProduct::where('user_id', $this->userId)
            ->select('id', 'name', 'description', 'unit_price', 'availability_quantity', 'quantity');

        if ($this->data !== null) {
            $query->whereBetween('created_at', [
                data_get($this->data, 'startDate'),
                data_get($this->data, 'endDate'),
            ]);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Description',
            'Unit_price',
            'Availability_quantity',
            'Quantity',
        ];
    }
}

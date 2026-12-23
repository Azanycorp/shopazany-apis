<?php

namespace App\Exports;

use App\Models\Product;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ProductExport implements FromCollection, WithHeadings
{
    public function __construct(protected string $userId) {}

    /**
     * @return Collection<int, Product>
     */
    public function collection(): Collection
    {
        return Product::where('user_id', $this->userId)
            ->select('id', 'name', 'description', 'price')
            ->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Description',
            'Price',
        ];
    }
}

<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class RkbuTemplateExport implements FromArray, WithHeadings
{
    public function __construct(private readonly array $fields)
    {
    }

    public function array(): array
    {
        // Keep a blank data row so the template has a header and can be imported as-is.
        return [array_fill(0, count($this->fields), null)];
    }

    public function headings(): array
    {
        return $this->fields;
    }
}

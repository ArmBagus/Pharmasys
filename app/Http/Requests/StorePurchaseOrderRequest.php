<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'po_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:po_date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.unit_conversion_id' => ['nullable', 'exists:product_unit_conversions,id'],
            'items.*.batch_number' => ['required', 'string', 'max:60'],
            'items.*.expiry_date' => ['required', 'date', 'after:today'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal harus ada 1 item produk pada faktur pembelian.',
            'items.*.expiry_date.after' => 'Tanggal kedaluwarsa obat pada faktur tidak boleh sudah lewat hari ini.',
            'items.*.batch_number.required' => 'Nomor batch produksi wajib diisi.',
        ];
    }
}
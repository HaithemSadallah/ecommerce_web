<?php
namespace App\Http\Requests\Product;
use Illuminate\Foundation\Http\FormRequest;
class StoreProductRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'name'        => ['required','string','max:255'],
            'description' => ['required','string'],
            'price'       => ['required','numeric','min:0'],
            'stock'       => ['required','integer','min:0'],
            'category_id' => ['required','exists:categories,id'],
            'images'      => ['sometimes','array','max:5'],
            'images.*'    => ['image','mimes:jpg,jpeg,png,webp','max:2048'],
        ];
    }
}

<?php
namespace App\Http\Requests\Product;
use Illuminate\Foundation\Http\FormRequest;
class UpdateProductRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'name'        => ['sometimes','string','max:255'],
            'description' => ['sometimes','string'],
            'price'       => ['sometimes','numeric','min:0'],
            'stock'       => ['sometimes','integer','min:0'],
            'category_id' => ['sometimes','exists:categories,id'],
            'images'      => ['sometimes','array','max:5'],
            'images.*'    => ['image','mimes:jpg,jpeg,png,webp','max:2048'],
        ];
    }
}

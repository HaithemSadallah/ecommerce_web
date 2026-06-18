<?php
namespace App\Http\Requests\Order;
use Illuminate\Foundation\Http\FormRequest;
class CheckoutRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'shipping_address'           => ['required','array'],
            'shipping_address.full_name' => ['required','string','max:100'],
            'shipping_address.street'    => ['required','string','max:255'],
            'shipping_address.city'      => ['required','string','max:100'],
            'shipping_address.state'     => ['required','string','max:100'],
            'shipping_address.zip'       => ['required','string','max:20'],
            'shipping_address.country'   => ['required','string','max:100'],
            'shipping_address.phone'     => ['required','string','max:20'],
            'payment_method'             => ['required','string','in:card,paypal,cod'],
            'notes'                      => ['nullable','string','max:500'],
        ];
    }
}

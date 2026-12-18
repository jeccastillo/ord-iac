<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
class RegisterRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return ['name'=>['required','string','max:255'], 'email'=>['required','email','max:255','unique:users,email',function ($attribute,$value,$fail) {
            $domain=strtolower(trim((string) config('services.iacademy_domain')));
            if ($domain !== '' && strtolower(substr(strrchr($value,'@') ?: '',1)) === $domain) $fail('Institutional accounts must sign in using SSO.');
        }], 'backup_email'=>['nullable','email','max:255'], 'password'=>['required','confirmed',Password::defaults()]];
    }
}

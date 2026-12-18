<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class ReviseManuscriptRequest extends FormRequest {
    public function authorize(): bool { return $this->user()->can('revise',$this->route('manuscript')); }
    public function rules(): array { return ['revision'=>['required','file','mimes:pdf,docx','extensions:pdf,docx','max:10240'], 'response_matrix'=>['required','file','mimes:pdf,docx','extensions:pdf,docx','max:10240']]; }
}

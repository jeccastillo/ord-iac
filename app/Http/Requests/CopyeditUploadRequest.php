<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class CopyeditUploadRequest extends FormRequest {
    public function authorize(): bool { return $this->user()->can('copyedit', $this->route('manuscript')); }
    public function rules(): array { return $this->route()->getName() === 'copyeditor.upload' ? ['file'=>['required','file','mimes:pdf,docx','extensions:pdf,docx','max:10240']] : []; }
}

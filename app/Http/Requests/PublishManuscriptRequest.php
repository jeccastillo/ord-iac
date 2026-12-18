<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class PublishManuscriptRequest extends FormRequest {
    public function authorize(): bool { return $this->user()->can('publish', $this->route('manuscript')); }
    public function rules(): array { return ['issue_id'=>['required','integer','exists:issues,id'], 'pages'=>['required','string','max:50'], 'published_at'=>['required','date_format:Y-m-d'], 'final_pdf'=>['required','file','mimes:pdf','extensions:pdf','mimetypes:application/pdf','max:20480']]; }
}

<?php
namespace App\Http\Requests;
use App\Enums\ArticleType;
use App\Models\Manuscript;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class SaveDraftRequest extends FormRequest {
    public function authorize(): bool { $draft=$this->route('manuscript'); return $draft ? $this->user()->can('updateDraft',$draft) : $this->user()->can('create',Manuscript::class); }
    public function rules(): array { return ['title'=>['nullable','string','max:255'],'abstract'=>['nullable','string','max:20000'],'keywords'=>['nullable','array','max:20'],'keywords.*'=>['required','string','max:100'],'subject_area'=>['nullable','string','max:255'],'article_type'=>['nullable',Rule::enum(ArticleType::class)],'coauthors'=>['nullable','array','max:50'],'coauthors.*.name'=>['required','string','max:255'],'coauthors.*.affiliation'=>['nullable','string','max:255'],'coauthors.*.email'=>['nullable','email','max:255'],'file_identified'=>['nullable','file','mimes:pdf,docx','extensions:pdf,docx','max:10240'],'file_anonymized'=>['nullable','file','mimes:pdf,docx','extensions:pdf,docx','max:10240']]; }
}

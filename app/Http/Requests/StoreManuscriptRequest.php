<?php
namespace App\Http\Requests;
use App\Enums\ArticleType;
use App\Models\Manuscript;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class StoreManuscriptRequest extends FormRequest {
    public function authorize(): bool {
        if (!$this->user()->can('create',Manuscript::class)) return false;
        $id=$this->input('draft_id'); if (!$id || !is_scalar($id) || !ctype_digit((string)$id)) return true;
        $draft=Manuscript::find($id); return !$draft || $this->user()->can('updateDraft',$draft);
    }
    public function rules(): array {
        $id=$this->input('draft_id'); $draft=is_scalar($id) && ctype_digit((string) $id) ? Manuscript::find($id) : null;
        $fileRule=fn ($kind)=>[$draft && $draft->files()->where('kind',$kind)->exists() ? 'nullable' : 'required','file','mimes:pdf,docx','extensions:pdf,docx','max:10240'];
        return ['draft_id'=>['nullable','integer','exists:manuscripts,id'],'title'=>['required','string','max:255'],'abstract'=>['required','string','max:20000'],'keywords'=>['required','array','min:1','max:20'],'keywords.*'=>['required','string','max:100'],'subject_area'=>['required','string','max:255'],'article_type'=>['required',Rule::enum(ArticleType::class)],'coauthors'=>['nullable','array','max:50'],'coauthors.*.name'=>['required','string','max:255'],'coauthors.*.affiliation'=>['nullable','string','max:255'],'coauthors.*.email'=>['nullable','email','max:255'],'file_anonymized'=>$fileRule('anonymized'),'file_identified'=>$fileRule('identified')];
    }
}


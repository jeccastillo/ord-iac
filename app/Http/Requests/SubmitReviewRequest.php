<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class SubmitReviewRequest extends FormRequest {
    public function authorize(): bool { return $this->user()->can('submit', $this->route('assignment')); }
    public function rules(): array { return ['scores'=>['required','array:originality,methodology,clarity,literature'], 'scores.originality'=>['required','integer','between:1,5'], 'scores.methodology'=>['required','integer','between:1,5'], 'scores.clarity'=>['required','integer','between:1,5'], 'scores.literature'=>['required','integer','between:1,5'], 'comments_to_authors'=>['required','string','max:20000'], 'comments_confidential'=>['nullable','string','max:20000'], 'recommendation'=>['required',Rule::in(['accept','minor_revisions','major_revisions','reject'])]]; }
}

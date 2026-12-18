<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Manuscript;
use Illuminate\Validation\Rule;
class EicActionRequest extends FormRequest {
    public function authorize(): bool { return $this->user()->can('manage',Manuscript::class); }
    public function rules(): array {
        return match ($this->route()->getName()) {
            'eic.manuscripts.deskDecision'=>['decision'=>['required',Rule::in(['send_to_review','return_for_formatting','desk_reject'])]],
            'eic.manuscripts.assignReviewer'=>['reviewer_id'=>['required','integer','exists:users,id']],
            'eic.manuscripts.decide'=>['decision'=>['required',Rule::in(['accept','minor_revisions','major_revisions','reject'])], 'comments'=>['nullable','string','max:20000'], 'revision_deadline'=>['nullable','date_format:Y-m-d','after:today',Rule::prohibitedIf(fn () => !in_array($this->input('decision'),['minor_revisions','major_revisions'],true))]],
            'eic.manuscripts.comments'=>['body'=>['required','string','max:20000'], 'visibility'=>['required',Rule::in(['everyone','reviewers','confidential','staff'])]],
            default=>[],
        };
    }
}


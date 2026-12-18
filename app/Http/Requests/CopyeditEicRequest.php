<?php
namespace App\Http\Requests;
use App\Models\Manuscript;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class CopyeditEicRequest extends FormRequest {
    public function authorize(): bool { return $this->user()->can('manage', Manuscript::class); }
    public function rules(): array {
        return match ($this->route()->getName()) {
            'eic.copyediting.assign'=>['language_editor_id'=>['required','integer','exists:users,id']],
            'eic.copyediting.checklist'=>['item'=>['required',Rule::in(['technical_formatting','layout_compliance'])], 'done'=>['required','boolean']],
            'eic.volumes.store'=>['number'=>['required','integer','min:1','max:9999','unique:volumes,number'], 'year'=>['required','integer','min:1900','max:2200']],
            'eic.issues.store'=>['volume_id'=>['required','integer','exists:volumes,id'], 'number'=>['required','integer','min:1','max:9999',Rule::unique('issues','number')->where('volume_id',$this->input('volume_id'))], 'year'=>['required','integer','min:1900','max:2200']],
            default=>[],
        };
    }
}

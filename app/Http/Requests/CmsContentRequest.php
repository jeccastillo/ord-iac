<?php
namespace App\Http\Requests;
use App\Models\{CmsPage,User};
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class CmsContentRequest extends FormRequest {
    // Same research_admin active-role rule as the user admin screens.
    public function authorize(): bool { return $this->user()->can('viewAny', User::class); }
    // Titles are plain text: strip markup so no consumer ever receives it.
    protected function prepareForValidation(): void {
        if (is_string($this->input('title'))) $this->merge(['title'=>trim(strip_tags($this->input('title')))]);
    }
    public function rules(): array {
        $page = $this->route('page'); $issue = $this->route('issue'); $body = ['required','string','max:200000'];
        return match ($this->route()->getName()) {
            'admin.pages.store','admin.pages.update' => [
                'title'=>['required','string','max:255'], 'body'=>$body,
                'slug'=>['required','string','max:120','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/','not_regex:/^activity-/',Rule::unique('cms_pages','slug')->ignore($page?->id),
                    // renaming a seeded slug would break the public nav links
                    ...($page && in_array($page->slug, CmsPage::PROTECTED_SLUGS, true) ? [Rule::in([$page->slug])] : [])],
            ],
            'admin.activities.store','admin.activities.update' => ['title'=>['required','string','max:255'], 'body'=>$body],
            'admin.news.store','admin.news.update' => ['title'=>['required','string','max:255'], 'excerpt'=>['required','string','max:500'], 'body'=>$body, 'published_at'=>['nullable','date']],
            'admin.volumes.store' => ['number'=>['required','integer','min:1','max:9999','unique:volumes,number'], 'year'=>['required','integer','min:1900','max:2200']],
            'admin.issues.store' => ['volume_id'=>['required','integer','exists:volumes,id'], 'number'=>['required','integer','min:1','max:9999',Rule::unique('issues','number')->where('volume_id',$this->input('volume_id'))], 'year'=>['required','integer','min:1900','max:2200']],
            'admin.issues.update' => ['number'=>['required','integer','min:1','max:9999',Rule::unique('issues','number')->where('volume_id',$issue?->volume_id)->ignore($issue?->id)], 'year'=>['required','integer','min:1900','max:2200']],
            default => [],
        };
    }
}

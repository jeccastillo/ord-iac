<?php
namespace App\Http\Controllers;
use App\Enums\ManuscriptStatus;
use App\Models\{CmsPage,ExpertiseTag,Issue,Manuscript,News};
use Illuminate\Http\Request;
use Inertia\Inertia;
class PublicController extends Controller {
    private function pdfUrl(Manuscript $m): ?string { return $m->files()->where('kind','published_pdf')->where('mime_type','application/pdf')->exists() ? route('article.pdf',$m->id) : null; }
    private function article(Manuscript $m): array {
        $accepted=$m->statusHistory()->where('to_status','accepted')->oldest('created_at')->value('created_at');
        return ['id'=>$m->id,'title'=>$m->title,'authors'=>$m->authors->map(fn ($author)=>['name'=>$author->name,'affiliation'=>$author->affiliation])->all(),'abstract'=>$m->abstract,'keywords'=>$m->keywords,'doi'=>$m->doi,'published_at'=>$m->published_at?->toISOString(),'pdf_url'=>$this->pdfUrl($m),'issue'=>$m->issue ? ['id'=>$m->issue->id,'volume'=>$m->issue->volume?->number,'number'=>$m->issue->number,'year'=>$m->issue->year] : null,'pages'=>$m->pages,'subject_area'=>$m->subject_area,'article_type_label'=>$m->article_type?->label(),'received_at'=>$m->submitted_at?->toISOString(),'accepted_at'=>$accepted ? \Illuminate\Support\Carbon::parse($accepted)->toISOString() : null];
    }
    public function home() {
        return Inertia::render('Public/Home',['news'=>News::query()->whereNotNull('published_at')->where('published_at','<=',now())->latest('published_at')->limit(5)->get(['id','title','excerpt','published_at']),'latestArticles'=>Manuscript::query()->with(['authors','issue.volume'])->publiclyPublished()->latest('published_at')->limit(5)->get()->map(fn ($m)=>$this->article($m)),'activities'=>CmsPage::where('slug','like','activity-%')->orderBy('created_at')->get(['id','title','slug','created_at'])->map(fn ($page)=>['id'=>$page->id,'title'=>$page->title,'date'=>$page->created_at?->toISOString()])]);
    }
    public function archive(Request $request) {
        $data=$request->validate(['q'=>['nullable','string','max:255'],'year'=>['nullable','integer','min:1900','max:9999'],'subject_area'=>['nullable','string','max:255']]);
        $q=$data['q'] ?? null; $year=$data['year'] ?? null; $subject=$data['subject_area'] ?? null;
        $issues=Issue::query()->with(['volume','manuscripts'=>fn ($query)=>$query->with('authors')->publiclyPublished()->when($q,fn ($query)=>$query->where('title','like','%'.$q.'%'))->when($subject,fn ($query)=>$query->where('subject_area',$subject))])->when($year,fn ($query)=>$query->where('year',$year))->get()->map(fn ($issue)=>['id'=>$issue->id,'volume'=>$issue->volume->number,'number'=>$issue->number,'year'=>$issue->year,'articles'=>$issue->manuscripts->map(fn ($m)=>['id'=>$m->id,'title'=>$m->title,'authors'=>$m->authors->pluck('name')->all(),'pages'=>$m->pages,'pdf_url'=>$this->pdfUrl($m)])])->filter(fn ($issue)=>$issue['articles']->isNotEmpty())->values();
        return Inertia::render('Public/Archive',['issues'=>$issues,'filters'=>['q'=>$q,'year'=>$year,'subject_area'=>$subject],'subjectAreas'=>ExpertiseTag::orderBy('name')->pluck('name')]);
    }
    public function bookOfAbstracts() {
        $issues=Issue::query()->with(['volume','manuscripts'=>fn ($query)=>$query->publiclyPublished()->with('authors')->latest('published_at')])->get()->filter(fn ($issue)=>$issue->manuscripts->isNotEmpty())
            ->sortByDesc(fn ($issue)=>[$issue->year,$issue->volume->number,$issue->number])->values()
            ->map(fn ($issue)=>['id'=>$issue->id,'volume'=>$issue->volume->number,'number'=>$issue->number,'year'=>$issue->year,'articles'=>$issue->manuscripts->map(fn ($m)=>['id'=>$m->id,'title'=>$m->title,'authors'=>$m->authors->map(fn ($a)=>['name'=>$a->name,'affiliation'=>$a->affiliation])->all(),'abstract'=>$m->abstract,'keywords'=>$m->keywords])->all()]);
        return Inertia::render('Public/BookOfAbstracts',['issues'=>$issues]);
    }
    public function articleShow(int $id) {
        $article=Manuscript::query()->with(['authors','issue.volume'])->publiclyPublished()->findOrFail($id);
        $related=$article->issue_id ? Manuscript::query()->where('issue_id',$article->issue_id)->whereKeyNot($article->id)->publiclyPublished()->latest('published_at')->limit(3)->get(['id','title']) : collect();
        return Inertia::render('Public/Article',['article'=>$this->article($article),'related'=>$related]);
    }
    public function pdf(int $id) {
        $article=Manuscript::publiclyPublished()->findOrFail($id);
        $file=$article->files()->where('kind','published_pdf')->where('mime_type','application/pdf')->latest('version')->firstOrFail();
        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($file->path),404);
        return \Illuminate\Support\Facades\Storage::disk('local')->download($file->path,'article-'.$article->id.'.pdf',['Content-Type'=>'application/pdf','X-Content-Type-Options'=>'nosniff']);
    }
    public function page(string $slug) { $page=CmsPage::where('slug',$slug)->firstOrFail(); return Inertia::render('Public/Page',['page'=>['title'=>$page->title,'slug'=>$page->slug,'body'=>app(\App\Services\HtmlSanitizer::class)->clean($page->body)]]); }
}


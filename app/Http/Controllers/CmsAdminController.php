<?php
namespace App\Http\Controllers;
use App\Http\Requests\CmsContentRequest;
use App\Models\{ActivityLog,CmsPage,Issue,News,User,Volume};
use App\Services\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
// Staff CMS (research_admin). Logs carry ids only, never request bodies.
class CmsAdminController extends Controller {
    private function log(Request $r, string $action, array $props): void { ActivityLog::create(['user_id'=>$r->user()->id,'action'=>$action,'properties'=>$props]); }
    private function html(string $html): string { return app(HtmlSanitizer::class)->clean($html); }
    private function isActivity(CmsPage $p): bool { return str_starts_with($p->slug, 'activity-'); }
    private function pageOf(CmsPage $p, bool $activity): CmsPage { abort_unless($this->isActivity($p) === $activity, 404); return $p; }
    public function content(Request $request) {
        Gate::authorize('viewAny', User::class);
        $pages = CmsPage::where('slug','not like','activity-%')->orderBy('title')->get(['id','title','slug','updated_at']);
        $activities = CmsPage::where('slug','like','activity-%')->latest()->get(['id','title','updated_at']);
        return Inertia::render('Admin/Content', [
            'pages'=>$pages, 'activities'=>$activities,
            'news'=>News::latest('published_at')->latest('id')->get(['id','title','published_at']),
            'volumes'=>Volume::orderByDesc('number')->get(['id','number','year']),
            'issues'=>Issue::with('volume')->withCount('manuscripts')->get()->sortByDesc(fn ($i)=>[$i->year,$i->volume->number,$i->number])->values()
                ->map(fn ($i)=>['id'=>$i->id,'label'=>'Vol. '.$i->volume->number.' No. '.$i->number,'number'=>$i->number,'year'=>$i->year,'articles_count'=>$i->manuscripts_count]),
        ]);
    }
    public function pageEdit(CmsContentRequest $request, ?CmsPage $page = null) {
        Gate::authorize('viewAny', User::class);
        if ($page) $this->pageOf($page, false);
        return Inertia::render('Admin/PageEdit', ['page'=>$page ? ['id'=>$page->id,'title'=>$page->title,'slug'=>$page->slug,'body'=>$page->body,'slug_locked'=>in_array($page->slug, CmsPage::PROTECTED_SLUGS, true)] : null]);
    }
    public function pageStore(CmsContentRequest $request) {
        $d = $request->validated(); $page = CmsPage::create(['title'=>$d['title'],'slug'=>$d['slug'],'body'=>$this->html($d['body'])]);
        $this->log($request, 'cms_page_created', ['page_id'=>$page->id,'slug'=>$page->slug]); return redirect()->route('admin.content');
    }
    public function pageUpdate(CmsContentRequest $request, CmsPage $page) {
        $this->pageOf($page, false); $d = $request->validated(); $page->update(['title'=>$d['title'],'slug'=>$d['slug'],'body'=>$this->html($d['body'])]);
        $this->log($request, 'cms_page_updated', ['page_id'=>$page->id,'slug'=>$page->slug]); return redirect()->route('admin.content');
    }
    public function pageDestroy(Request $request, CmsPage $page) {
        Gate::authorize('viewAny', User::class); $this->pageOf($page, false);
        abort_if(in_array($page->slug, CmsPage::PROTECTED_SLUGS, true), 403, 'This page is linked from the public navigation.');
        $page->delete(); $this->log($request, 'cms_page_deleted', ['page_id'=>$page->id,'slug'=>$page->slug]); return redirect()->route('admin.content');
    }
    public function activityEdit(CmsContentRequest $request, ?CmsPage $page = null) {
        Gate::authorize('viewAny', User::class);
        if ($page) $this->pageOf($page, true);
        return Inertia::render('Admin/ActivityEdit', ['activity'=>$page ? ['id'=>$page->id,'title'=>$page->title,'body'=>$page->body] : null]);
    }
    public function activityStore(CmsContentRequest $request) {
        $d = $request->validated(); $slug = 'activity-'.Str::slug($d['title']).'-'.Str::lower(Str::random(6));
        $page = CmsPage::create(['title'=>$d['title'],'slug'=>$slug,'body'=>$this->html($d['body'])]);
        $this->log($request, 'activity_created', ['page_id'=>$page->id]); return redirect()->route('admin.content');
    }
    public function activityUpdate(CmsContentRequest $request, CmsPage $page) {
        $this->pageOf($page, true); $d = $request->validated(); $page->update(['title'=>$d['title'],'body'=>$this->html($d['body'])]);
        $this->log($request, 'activity_updated', ['page_id'=>$page->id]); return redirect()->route('admin.content');
    }
    public function activityDestroy(Request $request, CmsPage $page) {
        Gate::authorize('viewAny', User::class); $this->pageOf($page, true); $page->delete();
        $this->log($request, 'activity_deleted', ['page_id'=>$page->id]); return redirect()->route('admin.content');
    }
    private function newsData(array $d): array { return ['title'=>$d['title'],'excerpt'=>strip_tags($d['excerpt']),'body'=>$this->html($d['body']),'published_at'=>$d['published_at'] ?? null]; }
    public function newsEdit(CmsContentRequest $request, ?News $news = null) {
        Gate::authorize('viewAny', User::class);
        return Inertia::render('Admin/NewsEdit', ['news'=>$news ? ['id'=>$news->id,'title'=>$news->title,'excerpt'=>$news->excerpt,'body'=>$news->body,'published_at'=>$news->published_at?->toISOString()] : null]);
    }
    public function newsStore(CmsContentRequest $request) {
        $news = News::create($this->newsData($request->validated())); $this->log($request, 'news_created', ['news_id'=>$news->id]); return redirect()->route('admin.content');
    }
    public function newsUpdate(CmsContentRequest $request, News $news) {
        $news->update($this->newsData($request->validated())); $this->log($request, 'news_updated', ['news_id'=>$news->id]); return redirect()->route('admin.content');
    }
    public function newsDestroy(Request $request, News $news) {
        Gate::authorize('viewAny', User::class); $news->delete(); $this->log($request, 'news_deleted', ['news_id'=>$news->id]); return redirect()->route('admin.content');
    }
    public function volumeStore(CmsContentRequest $request) {
        $v = Volume::create($request->validated()); $this->log($request, 'volume_created', ['volume_id'=>$v->id]); return back();
    }
    public function issueStore(CmsContentRequest $request) {
        $i = Issue::create($request->validated()); $this->log($request, 'issue_created', ['issue_id'=>$i->id]); return back();
    }
    public function issueUpdate(CmsContentRequest $request, Issue $issue) {
        $issue->update($request->validated()); $this->log($request, 'issue_updated', ['issue_id'=>$issue->id]); return back();
    }
}

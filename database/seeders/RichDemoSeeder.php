<?php
namespace Database\Seeders;
use App\Models\{CmsPage,ExpertiseTag,Issue,Manuscript,News,User,Volume};
use App\Notifications\StatusChanged;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
class RichDemoSeeder extends Seeder {
    public function run(): void {
        if (!app()->environment(['local','testing'])) return;
        $author=User::where('email','author@example.test')->firstOrFail();
        $eic=User::where('email','eic@example.test')->firstOrFail();
        foreach (['Research colloquium opens','New journal issue available','Faculty research showcase','Research methods workshop'] as $index=>$title) News::firstOrCreate(['title'=>$title],['excerpt'=>'A sample update from the Office of Research and Development.','body'=>'Development demonstration news.','published_at'=>sprintf('2024-03-%02d 08:00:00',$index+1)]);
        foreach (['Research seminar','Methods clinic','Research showcase'] as $index=>$title) CmsPage::firstOrCreate(['slug'=>'activity-demo-'.($index+1)],['title'=>$title,'body'=>'Development demonstration activity.','created_at'=>sprintf('2024-04-%02d 08:00:00',$index+1),'updated_at'=>sprintf('2024-04-%02d 08:00:00',$index+1)]);
        foreach ([['Research','original_research'],['Education','review_article'],['Technology','short_communication'],['Business','case_study']] as [$area]) ExpertiseTag::firstOrCreate(['name'=>$area]);
        foreach ([2023,2024] as $year) {
            $volume=Volume::firstOrCreate(['number'=>$year],['year'=>$year]);
            $issue=Issue::firstOrCreate(['volume_id'=>$volume->id,'number'=>1],['year'=>$year]);
            foreach ([['Research','original_research'],['Education','review_article'],['Technology','short_communication']] as $index=>[$area,$type]) {
                $title="Demo research $year ".($index+1);
                $paper=Manuscript::firstOrCreate(['title'=>$title],['user_id'=>$author->id,'issue_id'=>$issue->id,'abstract'=>'A sample abstract for archive and article demonstrations.','keywords'=>['research',$area],'subject_area'=>$area,'article_type'=>$type,'status'=>'published','submitted_at'=>"$year-01-10 08:00:00",'published_at'=>"$year-06-15 08:00:00",'pages'=>($index*10+1).'-'.($index*10+9)]);
                $paper->authors()->firstOrCreate(['position'=>0],['name'=>'Sample Researcher','email'=>null,'affiliation'=>'iACADEMY']);
                $paper->statusHistory()->firstOrCreate(['to_status'=>'accepted'],['user_id'=>$author->id,'from_status'=>'under_review','created_at'=>"$year-04-15 08:00:00",'updated_at'=>"$year-04-15 08:00:00"]);
                if ($index<2) {
                    $path="seed/rich-demo/$year-".($index+1).'.pdf';
                    if (!Storage::disk('local')->exists($path)) { $pdf=Pdf::loadHTML('<h1>Sample research article</h1><p>Demonstration document.</p>')->output(); if (!Storage::disk('local')->put($path,$pdf)) throw new \RuntimeException('Could not store demo PDF.'); }
                    $paper->files()->firstOrCreate(['kind'=>'published_pdf','version'=>1],['uploaded_by'=>$author->id,'path'=>$path,'original_name'=>'article.pdf','mime_type'=>'application/pdf']);
                }
            }
        }
        $editorRole=\App\Models\Role::firstOrCreate(['slug'=>'language_editor'],['name'=>'Language Editor']);
        $editor=User::firstOrCreate(['email'=>'language.editor@example.test'],['name'=>'Demo Language Editor','password'=>bcrypt('password'),'email_verified_at'=>now()]);
        $editor->roles()->syncWithoutDetaching([$editorRole->id]);
        foreach ([['Demo copyediting accepted','accepted',null],['Demo copyediting in progress','copyediting',$editor->id],['Demo copyediting ready','ready_for_publication',$editor->id]] as [$title,$status,$editorId]) {
            $paper=Manuscript::firstOrCreate(['title'=>$title],['user_id'=>$author->id,'abstract'=>'A sample abstract for copyediting demonstrations.','keywords'=>['research'],'subject_area'=>'Research','article_type'=>'original_research','status'=>$status,'language_editor_id'=>$editorId,'submitted_at'=>'2024-02-01 08:00:00']);
            $paper->authors()->firstOrCreate(['position'=>0],['name'=>'Sample Researcher','email'=>null,'affiliation'=>'iACADEMY']);
            $paper->statusHistory()->firstOrCreate(['to_status'=>'accepted'],['user_id'=>$eic->id,'from_status'=>'under_review']);
            if ($status === 'copyediting') $paper->files()->firstOrCreate(['kind'=>'copyedited','version'=>1],['uploaded_by'=>$editor->id,'path'=>'seed/rich-demo/2023-1.pdf','original_name'=>'copyedited.pdf','mime_type'=>'application/pdf']);
            if ($status === 'ready_for_publication') $paper->update(['publication_checklist'=>collect(\App\Models\Manuscript::CHECKLIST)->map(fn () => ['done_by'=>$eic->id,'done_at'=>now()->toISOString()])->all()]);
        }
        for ($i=1;$i<=6;$i++) $eic->notifications()->firstOrCreate(['id'=>sprintf('10000000-0000-4000-8000-%012d',$i)],['type'=>StatusChanged::class,'data'=>['title'=>sprintf('Demo unread notification %02d',$i),'status'=>'submitted'],'read_at'=>null]);
    }
}

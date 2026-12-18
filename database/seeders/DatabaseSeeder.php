<?php
namespace Database\Seeders;
use App\Enums\{ManuscriptStatus,Role as RoleEnum};
use App\Models\{CmsPage,Issue,Manuscript,Role,User,Volume};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        foreach (['Research','Education','Technology','Business'] as $name) \App\Models\ExpertiseTag::firstOrCreate(['name'=>$name]);
        foreach (RoleEnum::cases() as $role) Role::firstOrCreate(['slug'=>$role->value],['name'=>Str::title(str_replace('_',' ',$role->value))]);
        foreach (['about-us','research-activities','article-submission','project-submission','vision-mission','our-team','research-playbook','journal-access','book-of-abstracts'] as $slug) CmsPage::firstOrCreate(['slug'=>$slug], ['title'=>Str::title(str_replace('-', ' ', $slug)), 'body'=>'']);
        if (!app()->environment(['local','testing'])) return;
        foreach (RoleEnum::cases() as $role) {
            $user=User::firstOrCreate(['email'=>$role->value.'@example.test'],['name'=>Str::title(str_replace('_',' ',$role->value)).' Demo','password'=>'password','email_verified_at'=>now()]);
            $user->roles()->syncWithoutDetaching([Role::where('slug',$role->value)->value('id')]);
        }
        $authorRole=Role::where('slug','author')->firstOrFail();
        for ($i=1; $i<=25; $i++) {
            $sample=User::firstOrCreate(['email'=>sprintf('sample-author-%02d@example.test',$i)], ['name'=>sprintf('Sample Author %02d',$i),'password'=>'password','email_verified_at'=>now()]);
            $sample->roles()->syncWithoutDetaching([$authorRole->id]);
        }
        $eic=User::where('email','eic@example.test')->firstOrFail();
        for ($i=1; $i<=25; $i++) {
            $id=sprintf('00000000-0000-4000-8000-%012d',$i);
            $eic->notifications()->firstOrCreate(['id'=>$id], ['type'=>\App\Notifications\StatusChanged::class,'data'=>['title'=>sprintf('Sample notification %02d',$i),'status'=>'submitted'],'read_at'=>null]);
        }
        $author=User::where('email','author@example.test')->firstOrFail();
        $volume=Volume::firstOrCreate(['number'=>1],['year'=>now()->year]);
        $issue=Issue::firstOrCreate(['volume_id'=>$volume->id,'number'=>1],['year'=>now()->year]);
        $pdf=Pdf::loadHTML('<h1>Sample research article</h1><p>Development sample document.</p>')->output();
        foreach (ManuscriptStatus::cases() as $status) {
            $paper=Manuscript::firstOrCreate(['title'=>'Sample manuscript: '.$status->value], ['user_id'=>$author->id,'abstract'=>'Sample manuscript for development.','keywords'=>['research'],'subject_area'=>'Research','status'=>$status,'submitted_at'=>now(),'published_at'=>$status === ManuscriptStatus::Published ? now() : null,'issue_id'=>$status === ManuscriptStatus::Published ? $issue->id : null,'pages'=>$status === ManuscriptStatus::Published ? '1-5' : null]);
            if ($status === ManuscriptStatus::Published && !$paper->issue_id) $paper->update(['issue_id'=>$issue->id,'pages'=>'1-5','published_at'=>$paper->published_at ?? now()]);
            $paper->authors()->firstOrCreate(['email'=>$author->email],['name'=>$author->name,'position'=>0]);
            foreach (array_merge(['identified','anonymized'],$status === ManuscriptStatus::Published ? ['published_pdf'] : []) as $kind) {
                $path='seed/manuscript/'.$paper->id.'/'.$kind.'.pdf';
                if (!Storage::disk('local')->put($path,$pdf)) throw new \RuntimeException('Could not store sample file.');
                $paper->files()->firstOrCreate(['kind'=>$kind,'version'=>1],['uploaded_by'=>$author->id,'path'=>$path,'original_name'=>$kind.'.pdf','mime_type'=>'application/pdf']);
            }
        }
        $this->call(RichDemoSeeder::class);
    }
}




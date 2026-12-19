<?php
use App\Models\{User,Manuscript,ReviewAssignment,Issue};
$reviewer = User::where('email','reviewer@example.test')->first();
$other = User::where('email','language_editor@example.test')->first();
// 23: accepted -> walked through publish. Unique author + a completed review by the reviewer.
$m = Manuscript::find(23);
$m->authors()->where('position',0)->update(['name'=>'Zelda Walkauthor','email'=>'author@example.test']);
ReviewAssignment::firstOrCreate(['submission_type'=>'manuscript','submission_id'=>23,'reviewer_id'=>$reviewer->id],['accepted_at'=>now(),'completed_at'=>now()]);
// 13: in copyediting under ANOTHER language editor (F-03)
Manuscript::find(13)->forceFill(['language_editor_id'=>$other->id])->save();
// future-dated published article (F-12)
$f = Manuscript::create(['user_id'=>Manuscript::find(20)->user_id,'issue_id'=>3,'title'=>'Walk future dated article','abstract'=>'Should stay hidden until its date.','keywords'=>['research'],'subject_area'=>'Research','article_type'=>'original_research','status'=>'published','published_at'=>now()->addDays(30),'submitted_at'=>'2024-02-01 08:00:00']);
$f->authors()->create(['name'=>'Future Hidden Author','position'=>0]);
echo json_encode(['future_id'=>$f->id,'reviewer'=>$reviewer->name,'reviewer_id'=>$reviewer->id,'counts'=>['users'=>User::count(),'manuscripts'=>Manuscript::count(),'issues'=>Issue::count()]]),"\n";

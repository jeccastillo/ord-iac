<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Inertia\Inertia;
class NotificationController extends Controller {
    private function urlFor(Request $request, array $data): ?string {
        $id=$data['manuscript_id'] ?? null;
        if (!$id || !($manuscript=\App\Models\Manuscript::find($id))) return null;
        $role=$request->session()->get('active_role'); $user=$request->user();
        if (!$user->can('view',$manuscript)) return null;
        if ($role === 'author') return route('author.manuscripts.show',$manuscript,false);
        if ($role === 'eic') return route('eic.manuscripts.show',$manuscript,false);
        if ($role === 'reviewer') { $assignment=$manuscript->assignments()->where('reviewer_id',$user->id)->first(); return $assignment ? route('reviewer.review.show',$assignment,false) : null; }
        return null;
    }
    public function index(Request $request) {
        $query=$request->user()->notifications();
        $notifications=$query->latest()->paginate(20);
        $notifications->getCollection()->transform(fn ($n)=>['id'=>$n->id,'title'=>$n->data['title'] ?? 'Notification','body'=>isset($n->data['status']) ? 'Status changed to '.str_replace('_',' ',$n->data['status']).'.' : null,'url'=>$this->urlFor($request, $n->data),'read_at'=>$n->read_at,'created_at'=>$n->created_at]);
        \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $count = $request->user()->unreadNotifications()->update(['read_at'=>now()]);
            if ($count) \App\Models\ActivityLog::create(['user_id'=>$request->user()->id, 'action'=>'notifications_read', 'properties'=>['count'=>$count]]);
        });
        return Inertia::render('Portal/Notifications',['notifications'=>$notifications]);
    }
}



<?php
namespace App\Http\Controllers;
use App\Models\{ActivityLog,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
class AdminController extends Controller {
    public function users(Request $request) {
        Gate::authorize('viewAny',User::class);
        $data=$request->validate(['q'=>['nullable','string','max:255'],'role'=>['nullable','string','max:255']]); $q=$data['q'] ?? null; $role=$data['role'] ?? null;
        $users=User::query()->with('roles:id,slug,name')->when($q,fn ($query)=>$query->where(fn ($query)=>$query->where('name','like','%'.$q.'%')->orWhere('email','like','%'.$q.'%')))->when($role,fn ($query)=>$query->whereHas('roles',fn ($query)=>$query->where('slug',$role)))->paginate(20)->withQueryString();
        $users->getCollection()->transform(fn ($u)=>['id'=>$u->id,'name'=>$u->name,'email'=>$u->email,'roles'=>$u->roles,'affiliation'=>$u->affiliation,'login'=>$u->last_login_at,'status'=>$u->status]);
        return Inertia::render('Admin/Users',['users'=>$users,'filters'=>['q'=>$q,'role'=>$role]]);
    }
    public function activity() { Gate::authorize('viewAny',User::class); return Inertia::render('Admin/Activity',['activities'=>ActivityLog::with('user:id,name')->latest()->paginate(20)]); }
}

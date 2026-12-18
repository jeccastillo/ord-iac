<?php
namespace App\Http\Controllers;
use App\Models\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
class FileController extends Controller {
    public function show(File $file) { Gate::authorize('view',$file); abort_unless(Storage::disk('local')->exists($file->path),404); return Storage::disk('local')->download($file->path, $file->original_name); }
}

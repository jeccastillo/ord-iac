<?php
namespace App\Services;
use App\Models\File;
use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
class FileStore {
    public function store(Manuscript $submission, UploadedFile $upload, string $kind, User $actor): File {
        return DB::transaction(function () use ($submission, $upload, $kind, $actor) {
            Manuscript::query()->whereKey($submission->id)->lockForUpdate()->firstOrFail();
            $version = ((int) $submission->files()->where('kind', $kind)->max('version')) + 1;
            $path = $upload->store('submissions/manuscript/'.$submission->id, 'local');
            if ($path === false) throw new RuntimeException('File storage failed.');
            try { $file=$submission->files()->create(['uploaded_by'=>$actor->id, 'kind'=>$kind, 'version'=>$version, 'path'=>$path, 'original_name'=>$upload->getClientOriginalName(), 'mime_type'=>$upload->getMimeType() ?? 'application/octet-stream']); \App\Models\ActivityLog::create(['submission_type'=>'manuscript','submission_id'=>$submission->id,'user_id'=>$actor->id,'action'=>'file_uploaded','properties'=>['kind'=>$kind,'version'=>$version]]); return $file; }
            catch (\Throwable $e) { Storage::disk('local')->delete($path); throw $e; }
        });
    }
}


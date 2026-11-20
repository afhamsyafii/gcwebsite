<?php

namespace App\Services;

use App\Models\CareerApplication;
use App\Security\Rbac;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

final class ApplicantDocuments
{
    public function path(string $path): string
    {
        if (! preg_match('~^(resumes|additional_docs)/[a-zA-Z0-9_-][a-zA-Z0-9._-]*$~D', $path)) {
            throw new RuntimeException('Invalid private document path.');
        }
        $cfg = config('filesystems.disks.local');
        if (($cfg['driver'] ?? '') !== 'local') {
            throw new RuntimeException('Applicant documents require local private storage.');
        }
        $disk = Storage::disk('local');
        $root = rtrim($disk->path(''), DIRECTORY_SEPARATOR);
        if (! is_dir($root) && ! mkdir($root, 0700, true) && ! is_dir($root)) {
            throw new RuntimeException('Private storage unavailable.');
        }
        if (is_link($root)) {
            throw new RuntimeException('Private document root cannot be a link.');
        }
        foreach ([public_path(), storage_path('app/public')] as $p) {
            $p = realpath($p) ?: $p;
            $r = realpath($root);
            if ($r === $p || str_starts_with($r, $p.DIRECTORY_SEPARATOR)) {
                throw new RuntimeException('Applicant storage cannot be public.');
            }
        }
        $walk = $root;
        foreach (explode('/', $path) as $part) {
            $walk .= DIRECTORY_SEPARATOR.$part;
            if (is_link($walk)) {
                throw new RuntimeException('Document links are forbidden.');
            }
        }
        if (file_exists($walk) && (! is_file($walk) || ! str_starts_with(realpath($walk), realpath($root).DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('Invalid document location.');
        }

        return $walk;
    }

    public function validate(UploadedFile $f, string $field, int $max = 4096): void
    {
        $ext = strtolower($f->getClientOriginalExtension());
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f->getRealPath());
        $allowed = ['pdf' => ['application/pdf'], 'doc' => ['application/msword'], 'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip']];
        if ($field === 'additional_doc_path') {
            $allowed += ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']];
        }
        if (! $f->isValid() || ! isset($allowed[$ext]) || ! in_array($mime, $allowed[$ext], true) || $f->getSize() > $max * 1024) {
            throw ValidationException::withMessages([$field => 'Use a permitted document with matching extension/MIME and within the stated size limit.']);
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
            $d = @getimagesize($f->getRealPath());
            if (! $d || $d[0] > 6000 || $d[1] > 6000 || $d[0] * $d[1] > 20000000) {
                throw ValidationException::withMessages([$field => 'Image dimensions exceed the permitted limit.']);
            }
        }
        if ($ext === 'docx') {
            $z = new ZipArchive;
            if ($z->open($f->getRealPath()) !== true) {
                throw ValidationException::withMessages([$field => 'Invalid DOCX document.']);
            }
            try {
                $size = 0;
                if ($z->numFiles > 300 || $z->locateName('[Content_Types].xml') === false || $z->locateName('word/document.xml') === false) {
                    throw new RuntimeException;
                }
                for ($i = 0; $i < $z->numFiles; $i++) {
                    $s = $z->statIndex($i);
                    $name = $s['name'];
                    $size += $s['size'];
                    $z->getExternalAttributesIndex($i, $ops, $attrs);
                    if (str_contains($name, '\\') || str_starts_with($name, '/') || preg_match('~(^|/)\.\.?(/|$)|:|\.(bin|exe|php|js|html?)$~i', $name) || (($attrs >> 16) & 0170000) === 0120000 || $size > 20 * 1024 * 1024) {
                        throw new RuntimeException;
                    }
                }
            } catch (\Throwable) {
                throw ValidationException::withMessages([$field => 'Use a bounded, non-macro DOCX document without unsafe archive entries.']);
            } finally {
                $z->close();
            }
        }
    }

    public function prepare(array $files, int $max = 4096): array
    {
        $prepared = [];
        try {
            foreach ($files as $field => $f) {
                if (! in_array($field, ['resume_path', 'additional_doc_path'], true)) {
                    throw new RuntimeException('Unknown document field.');
                }
                $this->validate($f, $field, $max);
                $folder = $field === 'resume_path' ? 'resumes' : 'additional_docs';
                $path = $folder.'/'.Str::uuid().'.'.strtolower($f->getClientOriginalExtension());
                $task = DB::table('document_file_tasks')->insertGetId(['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
                $prepared[$field] = ['path' => $path, 'task' => $task, 'size' => $f->getSize(), 'hash' => hash_file('sha256', $f->getRealPath())];
                $this->path($path);
                $d = Storage::disk('local');
                if ($d->exists($path)) {
                    throw new RuntimeException('Document path collision.');
                }
                $stored = $d->putFileAs($folder, $f, basename($path));
                if ($stored !== $path || ! $d->exists($path) || ! hash_equals($prepared[$field]['hash'], hash('sha256', $d->get($path)))) {
                    throw new RuntimeException('Private document write failed.');
                }
            }

            return $prepared;
        } catch (\Throwable $e) {
            $this->abandon($prepared);
            if ($e instanceof ValidationException) {
                throw $e;
            }
            throw new RuntimeException('Private document preparation failed.');
        }
    }

    public function adopt(CareerApplication $application, array $prepared): void
    {
        foreach ($prepared as $field => $p) {
            $journal = DB::table('document_file_tasks')->where('id', $p['task'])->lockForUpdate()->first();
            $path = $this->path($p['path']);
            if (! $journal || ! is_file($path) || ! hash_equals($p['hash'], hash_file('sha256', $path))) {
                throw new RuntimeException('Prepared document unavailable.');
            }
            $old = $application->$field;
            $application->$field = $p['path'];
            DB::table('document_file_tasks')->where('id', $p['task'])->delete();
            if ($old && $old !== $p['path']) {
                $this->retire($old);
            }
        }
    }

    public function retire(string $path): void
    {
        DB::table('document_file_tasks')->insertOrIgnore(['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
        $id = DB::table('document_file_tasks')->where('path', $path)->value('id');
        DB::afterCommit(fn () => $this->cleanup((int) $id));
    }

    public function abandon(array $prepared): void
    {
        foreach ($prepared as $p) {
            $this->cleanup((int) $p['task']);
        }
    }

    public function cleanup(int $id): bool
    {
        try {
            return Rbac::mutate(function () use ($id) {
                $t = DB::table('document_file_tasks')->where('id', $id)->lockForUpdate()->first();
                if (! $t) {
                    return true;
                }
                if (CareerApplication::where('resume_path', $t->path)->orWhere('additional_doc_path', $t->path)->exists()) {
                    return false;
                }
                $file = $this->path($t->path);
                $d = Storage::disk('local');
                if (is_file($file) && ! $d->delete($t->path)) {
                    return false;
                }
                DB::table('document_file_tasks')->where('id', $id)->delete();

                return true;
            });
        } catch (\Throwable) {
            return false;
        }
    }
}

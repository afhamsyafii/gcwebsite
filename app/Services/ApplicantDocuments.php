<?php

namespace App\Services;

use App\Models\CareerApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class ApplicantDocuments
{
    public function replace(int $id, array $values, array $files): void
    {
        $tasks = [];
        try {
            foreach ($files as $field => $file) {
                $folder = $field === 'resume_path' ? 'resumes' : 'additional_docs';
                $path = $folder.'/'.$file->hashName();
                $task = DB::table('document_file_tasks')->insertGetId(['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
                $tasks[] = $task;
                $disk = Storage::disk('local');
                $stored = $disk->putFileAs($folder, $file, basename($path));
                if ($stored !== $path || ! $disk->exists($path) || ! hash_equals(hash_file('sha256', $file->getRealPath()), hash('sha256', $disk->get($path)))) {
                    throw new RuntimeException('Replacement could not be stored and verified.');
                }
                $values[$field] = $path;
            }
            $retired = DB::transaction(function () use ($id, $values, $files, $tasks) {
                $application = CareerApplication::whereKey($id)->lockForUpdate()->firstOrFail();
                $old = [];
                foreach ($files as $field => $file) {
                    if ($application->$field) {
                        $old[] = $application->$field;
                    }
                }
                $application->update($values);
                DB::table('document_file_tasks')->whereIn('id', $tasks)->delete();
                $retired = [];
                foreach (array_unique($old) as $path) {
                    DB::table('document_file_tasks')->insertOrIgnore(['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
                    $retired[] = DB::table('document_file_tasks')->where('path', $path)->value('id');
                }

                return $retired;
            });
        } catch (Throwable $e) {
            foreach ($tasks as $task) {
                $this->cleanup($task);
            }
            throw $e;
        }
        foreach ($retired as $task) {
            $this->cleanup($task);
        }
    }

    public function cleanup(int $id): bool
    {
        try {
            $task = DB::table('document_file_tasks')->find($id);
            if (! $task) {
                return true;
            }
            // Never delete a referenced file or traverse out of the document directories.
            if (! preg_match('#^(resumes|additional_docs)/[a-zA-Z0-9._-]+$#D', $task->path) ||
                CareerApplication::where('resume_path', $task->path)->orWhere('additional_doc_path', $task->path)->exists()) {
                return false;
            }
            $disk = Storage::disk('local');
            if ($disk->exists($task->path) && ! $disk->delete($task->path)) {
                return false;
            }
            DB::table('document_file_tasks')->where('id', $id)->delete();

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}

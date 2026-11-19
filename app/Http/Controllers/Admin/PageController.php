<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;


class PageController extends Controller
{
    /**
     * Display pages under selected group
     */
    public function index(PageGroup $group)
    {
        $pages = Page::where('page_group_id', $group->id)
            ->latest()
            ->get();

        return view(
            'admin.pages.index',
            [
                'group' => $group,
                'pages' => $pages,
            ]
        );
    }

    /**
     * Show create page form
     */
    public function create(PageGroup $group)
    {
        return view(
            'admin.pages.create',
            [
                'group' => $group,
            ]
        );
    }

    /**
     * Store page
     */
    public function store(Request $request)
    {
        $request->validate([
            'page_group_id' => 'required|exists:page_groups,id',
            'page_name' => 'required|string|max:255',

            'page_type' => [
                'required',
                'in:wysiwyg,html,static',
            ],

            'page_content' => 'nullable|string',

            'html_file' => [
                'nullable',
                'file',
                'mimes:html,htm',
                'max:5120',
            ],

            'static_zip' => [
                'nullable',
                'file',
                'mimes:zip',
                'max:51200',
            ],

            'is_active' => 'nullable|boolean',
        ]);

        $slug = Str::slug($request->page_name);

        $page = Page::create([
            'page_group_id' => $request->page_group_id,
            'page_name' => $request->page_name,
            'slug' => $slug,
            'page_type' => $request->page_type,
            'page_content' => $request->page_type === 'wysiwyg'
                ? $request->page_content
                : null,
            'is_active' => $request->boolean('is_active'),
        ]);

        /* HTML File */

        if ($request->page_type === 'html' && $request->hasFile('html_file')) {

            $directory = public_path(
                "custom-pages/{$page->id}"
            );

            File::makeDirectory(
                $directory,
                0755,
                true,
                true
            );

            $request->file('html_file')->move(
                $directory,
                'index.html'
            );

            $page->update([
                'file_path' => "custom-pages/{$page->id}",
            ]);
        }

        /* Static ZIP */

        if ($request->page_type === 'static' && $request->hasFile('static_zip')) {

            $zip = new ZipArchive;

            $zipFile = $request->file('static_zip')->getRealPath();

            if ($zip->open($zipFile) !== true) {

                $page->delete();

                return back()
                    ->withInput()
                    ->withErrors([
                        'static_zip' => 'Unable to open ZIP file.',
                    ]);
            }

            $directory = public_path(
                "custom-pages/{$page->id}"
            );

            File::makeDirectory(
                $directory,
                0755,
                true,
                true
            );

            /* Security check */

            for ($i = 0; $i < $zip->numFiles; $i++) {

                $fileName = $zip->getNameIndex($i);

                if (
                    str_contains($fileName, '../') ||
                    str_contains($fileName, '..\\') ||
                    str_starts_with($fileName, '/') ||
                    preg_match('/^[A-Za-z]:[\\\\\/]/', $fileName)
                ) {

                    $zip->close();

                    File::deleteDirectory($directory);
                    $page->delete();

                    return back()
                        ->withInput()
                        ->withErrors([
                            'static_zip' =>
                                'ZIP contains an invalid file path.',
                        ]);
                }

                /* Block dangerous files */

                $extension = strtolower(
                    pathinfo($fileName, PATHINFO_EXTENSION)
                );

                $allowedExtensions = [
                    'html',
                    'htm',
                    'css',
                    'js',
                    'json',
                    'map',

                    'jpg',
                    'jpeg',
                    'png',
                    'gif',
                    'webp',
                    'svg',
                    'ico',

                    'woff',
                    'woff2',
                    'ttf',
                    'otf',

                    'mp4',
                    'webm',

                    'txt',
                ];

                if (
                    $extension !== '' &&
                    !in_array($extension, $allowedExtensions)
                ) {

                    $zip->close();

                    File::deleteDirectory($directory);
                    $page->delete();

                    return back()
                        ->withInput()
                        ->withErrors([
                            'static_zip' =>
                                "File type .$extension is not allowed in the ZIP.",
                        ]);
                }
            }

            /* Extract ZIP */

            $zip->extractTo($directory);

            $zip->close();

            /* Find index.html */

            /* Find index.html */

            $indexPath = $directory . '/index.html';

            /*
            |--------------------------------------------------------------------------
            | If index.html is inside a single root folder
            |--------------------------------------------------------------------------
            */

            if (!File::isFile($indexPath)) {

                $directories = File::directories($directory);

                if (count($directories) === 1) {

                    $rootDirectory = $directories[0];

                    $nestedIndexPath = $rootDirectory . '/index.html';

                    if (File::isFile($nestedIndexPath)) {

                        /*
                        |--------------------------------------------------------------------------
                        | Move everything from the root folder to the page directory
                        |--------------------------------------------------------------------------
                        */

                        foreach (File::allFiles($rootDirectory) as $file) {

                            $relativePath = $file->getRelativePathname();

                            $destination = $directory . '/' . $relativePath;

                            File::ensureDirectoryExists(
                                dirname($destination)
                            );

                            File::move(
                                $file->getPathname(),
                                $destination
                            );
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | Remove the now-empty root directory
                        |--------------------------------------------------------------------------
                        */

                        File::deleteDirectory($rootDirectory);

                        $indexPath = $directory . '/index.html';
                    }
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Final index.html check
            |--------------------------------------------------------------------------
            */

            if (!File::isFile($indexPath)) {

                File::deleteDirectory($directory);
                $page->delete();

                return back()
                    ->withInput()
                    ->withErrors([
                        'static_zip' =>
                            'ZIP must contain an index.html file.',
                    ]);
            }

            $page->update([
                'file_path' => "custom-pages/{$page->id}",
            ]);
        }

        return redirect()
            ->route(
                'custom.pages.index',
                $page->page_group_id
            )
            ->with(
                'success',
                'Page created successfully.'
            );
    }

    /**
     * Edit page
     */
    public function edit(Page $customPages)
    {
        return view(
            'admin.pages.edit',
            [
                'page' => $customPages,
                'group' => $customPages->group,
            ]
        );
    }

    /**
     * Update page
     */
    public function update(Request $request, Page $customPages)
    {
        $request->validate([
            'page_name' => 'required|string|max:255',

            'page_type' => [
                'required',
                'in:wysiwyg,html,static',
            ],

            'page_content' => 'nullable|string',

            'html_file' => [
                'nullable',
                'file',
                'mimes:html,htm',
                'max:5120',
            ],

            'static_zip' => [
                'nullable',
                'file',
                'mimes:zip',
                'max:51200',
            ],

            'is_active' => 'nullable|boolean',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Basic page update
        |--------------------------------------------------------------------------
        */

        $customPages->update([
            'page_name' => $request->page_name,
            'slug' => Str::slug($request->page_name),
            'page_type' => $request->page_type,

            'page_content' => $request->page_type === 'wysiwyg'
                ? $request->page_content
                : null,

            'is_active' => $request->boolean('is_active'),
        ]);


        /*
        |--------------------------------------------------------------------------
        | HTML
        |--------------------------------------------------------------------------
        */

        if (
            $request->page_type === 'html' &&
            $request->hasFile('html_file')
        ) {

            $directory = public_path(
                "custom-pages/{$customPages->id}"
            );

            File::deleteDirectory($directory);

            File::makeDirectory(
                $directory,
                0755,
                true,
                true
            );

            $request->file('html_file')->move(
                $directory,
                'index.html'
            );

            $customPages->update([
                'file_path' =>
                    "custom-pages/{$customPages->id}",
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Static ZIP
        |--------------------------------------------------------------------------
        */

        if (
            $request->page_type === 'static' &&
            $request->hasFile('static_zip')
        ) {

            File::deleteDirectory(
                public_path("custom-pages/{$customPages->id}")
            );

            $zip = new ZipArchive;

            $zipFile = $request->file('static_zip')->getRealPath();

            if ($zip->open($zipFile) !== true) {

                return back()
                    ->withInput()
                    ->withErrors([
                        'static_zip' => 'Unable to open ZIP file.',
                    ]);
            }

            $directory = public_path(
                "custom-pages/{$customPages->id}"
            );

            File::makeDirectory(
                $directory,
                0755,
                true,
                true
            );


            /*
            |--------------------------------------------------------------------------
            | Validate ZIP
            |--------------------------------------------------------------------------
            */

            for ($i = 0; $i < $zip->numFiles; $i++) {

                $fileName = $zip->getNameIndex($i);

                if (
                    str_contains($fileName, '../') ||
                    str_contains($fileName, '..\\') ||
                    str_starts_with($fileName, '/') ||
                    preg_match('/^[A-Za-z]:[\\\\\/]/', $fileName)
                ) {

                    $zip->close();

                    File::deleteDirectory($directory);

                    return back()
                        ->withInput()
                        ->withErrors([
                            'static_zip' =>
                                'ZIP contains an invalid file path.',
                        ]);
                }

                $extension = strtolower(
                    pathinfo($fileName, PATHINFO_EXTENSION)
                );

                $allowedExtensions = [
                    'html',
                    'htm',
                    'css',
                    'js',
                    'json',
                    'map',
                    'jpg',
                    'jpeg',
                    'png',
                    'gif',
                    'webp',
                    'svg',
                    'ico',
                    'woff',
                    'woff2',
                    'ttf',
                    'otf',
                    'mp4',
                    'webm',
                    'txt',
                ];

                if (
                    $extension !== '' &&
                    !in_array($extension, $allowedExtensions)
                ) {

                    $zip->close();

                    File::deleteDirectory($directory);

                    return back()
                        ->withInput()
                        ->withErrors([
                            'static_zip' =>
                                "File type .$extension is not allowed.",
                        ]);
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Extract
            |--------------------------------------------------------------------------
            */

            $zip->extractTo($directory);

            $zip->close();


            /*
            |--------------------------------------------------------------------------
            | Check index.html
            |--------------------------------------------------------------------------
            */

            if (!File::isFile($directory . '/index.html')) {

                File::deleteDirectory($directory);

                return back()
                    ->withInput()
                    ->withErrors([
                        'static_zip' =>
                            'ZIP must contain an index.html file.',
                    ]);
            }

            $customPages->update([
                'file_path' =>
                    "custom-pages/{$customPages->id}",
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Switching back to WYSIWYG
        |--------------------------------------------------------------------------
        */

        if ($request->page_type === 'wysiwyg') {

            File::deleteDirectory(
                public_path("custom-pages/{$customPages->id}")
            );

            $customPages->update([
                'file_path' => null,
            ]);
        }


        return redirect()
            ->route(
                'custom.pages.index',
                $customPages->page_group_id
            )
            ->with(
                'success',
                'Page updated successfully.'
            );
    }

    /**
     * Delete page
     */
    public function destroy(Page $customPages)
    {
        $groupId = $customPages->page_group_id;

        File::deleteDirectory(
            public_path("custom-pages/{$customPages->id}")
        );

        $customPages->delete();

        return redirect()
            ->route(
                'custom.pages.index',
                $groupId
            )
            ->with(
                'success',
                'Page deleted successfully.'
            );
    }
}
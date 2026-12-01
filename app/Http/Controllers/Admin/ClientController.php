<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientHistoricalFile;
use App\Services\Clients\ClientFiles;
use App\Services\Clients\FileStorage;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use RuntimeException;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface as KernelHttpException;

class ClientController extends Controller
{
    public function index()
    {
        return view('admin.clients.index', ['clients' => Client::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.clients.create');
    }

    public function store(Request $request, ClientFiles $files)
    {
        return $this->save($request, $files);
    }

    public function edit(Client $client)
    {
        return view('admin.clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client, ClientFiles $files)
    {
        return $this->save($request, $files, $client);
    }

    private function save(Request $request, ClientFiles $files, ?Client $client = null)
    {
        $data = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            '_version' => [$client ? 'required' : 'prohibited', 'string', 'size:64'],
            'website_url' => ['nullable', 'string', 'max:2048'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
            'publication_status' => ['sometimes', 'required', 'in:hidden,published'],
            'file_path' => [$client ? 'nullable' : 'required', 'file', 'max:'.FileStorage::MAX_KB],
        ]);
        $publish = isset($data['publication_status']) ? $data['publication_status'] === 'published' : null;
        try {
            $files->save($request->user(), (string) $request->session()->get('auth_version'), $client?->id,
                $data['_version'] ?? null, $data['client_name'], $request->file('file_path'), $publish,
                Arr::only($data, ['website_url', 'sort_order']));
        } catch (RuntimeException $e) {
            if ($e instanceof KernelHttpException || $e instanceof ModelNotFoundException) {
                throw $e;
            }

            return back()->withInput($request->only(['client_name', 'website_url', 'sort_order', 'publication_status']))->withErrors(['file_path' => 'The Client record could not be saved. Please try again.']);
        }

        return redirect()->route('clients.index')->with('success', $client ? 'Client updated successfully.' : 'Client created successfully.');
    }

    public function destroy(Request $request, Client $client, ClientFiles $files)
    {
        $data = $request->validate(['_version' => ['required', 'string', 'size:64']]);
        try {
            $files->delete($request->user(), (string) $request->session()->get('auth_version'), $client->id, $data['_version']);
        } catch (RuntimeException $e) {
            if ($e instanceof KernelHttpException || $e instanceof ModelNotFoundException) {
                throw $e;
            }

            return back()->withErrors(['file_path' => 'The Client record could not be deleted. Please try again.']);
        }

        return redirect()->route('clients.index')->with('success', 'Client deleted successfully.');
    }

    public function download(Request $request, Client $client, ClientFiles $files)
    {
        [$bytes, $name] = $files->download($request->user(), (string) $request->session()->get('auth_version'), $client->id);

        return $this->fileResponse($bytes, 'application/octet-stream', $name);
    }

    public function preview(Request $request, Client $client, ClientFiles $files)
    {
        [$bytes, $type] = $files->preview($request->user(), (string) $request->session()->get('auth_version'), $client->id);

        return $this->fileResponse($bytes, $type);
    }

    public function history()
    {
        return view('admin.clients.history', [
            'current' => Client::where(fn ($q) => $q->whereNull('file_classification')->orWhere('file_classification', Client::PRIVATE_FILE))
                ->orderBy('id')->paginate(20, ['*'], 'attached'),
            'archive' => ClientHistoricalFile::orderBy('id')->paginate(20, ['*'], 'detached'),
        ]);
    }

    public function historicalDownload(Request $request, ClientHistoricalFile $historical, ClientFiles $files)
    {
        [$bytes, $name] = $files->historicalDownload($request->user(), (string) $request->session()->get('auth_version'), $historical->id);

        return $this->fileResponse($bytes, 'application/octet-stream', $name);
    }

    private function fileResponse(string $bytes, string $type, ?string $name = null)
    {
        $response = response($bytes, 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
        ]);
        if ($name !== null) {
            $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name));
        }

        return $response;
    }
}

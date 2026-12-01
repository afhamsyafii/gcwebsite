<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\Clients\ClientFiles;
use App\Services\Clients\FileStorage;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface as KernelHttpException;

class ClientController extends Controller
{
    public function index()
    {
        return view('admin.clients.index', ['clients' => Client::orderBy('id')->get()]);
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
            'publish_branding' => ['sometimes', 'boolean'],
            'file_path' => [$client && ! $request->boolean('publish_branding') ? 'nullable' : 'required', 'file', 'max:'.FileStorage::MAX_KB],
        ]);
        try {
            $files->save($request->user(), (string) $request->session()->get('auth_version'), $client?->id,
                $data['_version'] ?? null, $data['client_name'], $request->file('file_path'), $request->boolean('publish_branding'));
        } catch (RuntimeException $e) {
            if ($e instanceof KernelHttpException || $e instanceof ModelNotFoundException) {
                throw $e;
            }

            return back()->withInput($request->only('client_name'))->withErrors(['file_path' => 'The Client record could not be saved. Please try again.']);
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
        $response = response($bytes, 200, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
        ]);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name));

        return $response;
    }
}

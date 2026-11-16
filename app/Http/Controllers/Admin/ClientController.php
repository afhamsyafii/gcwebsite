<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.clients.index', [
            'client' => Client::all(), // Replace with actual client data retrieval
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.clients.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validate and store the new client
        request()->validate([
            'client_name' => 'required|string|max:255',
            'file_path' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx|extensions:jpg,jpeg,png,pdf,doc,docx|max:4096',
        ]);

        Client::create([
            'client_name' => $request->input('client_name'),
            'file_path' => $request->file('file_path')->store('clients_files', 'public'),
        ]);

        return redirect('admin/clients')->with('success', 'Client created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return view('admin.clients.edit', [
            'client' => Client::findOrFail($id),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Client $client)
    {
        // Validate and update the client
        request()->validate([
            'client_name' => 'required|string|max:255',
            'file_path' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx|extensions:jpg,jpeg,png,pdf,doc,docx|max:4096',
        ]);

        if (request()->hasFile('file_path')) {
            // delete old file if exists
            if ($client->file_path && Storage::disk('public')->exists($client->file_path)) {
                Storage::disk('public')->delete($client->file_path);
            }

            $file_path = request('file_path')->store('clients_files', 'public');
        } else {
            $file_path = $client->file_path;
        }

        $client->update([
            'client_name' => request('client_name'),
            'file_path' => $file_path,
        ]);

        return redirect('admin/clients')->with('success', 'Client updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $client = Client::findOrFail($id);

        // Delete the associated file if it exists
        if ($client->file_path && Storage::disk('public')->exists($client->file_path)) {
            Storage::disk('public')->delete($client->file_path);
        }

        $client->delete();

        return redirect('admin/clients')->with('success', 'Client deleted successfully.');
    }
}

<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Service;
use App\Models\Contact;
use App\Models\Notification;
use Illuminate\Support\Facades\Mail;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('frontend.services.index', [
            'client' => Client::all(),
            'service' => Service::all(),
        ]);
    }

    public function quote(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'email'     => 'required|email',
            'phone'     => 'required|string|max:20',
            'message'   => 'required|string',
        ]);

        $title = Service::where('service_slug', request()->slug)->first()->service_title;

        $contact = Contact::create([
            'full_name' => $request->full_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'subject' => 'Service Quote Request: ' . $title,
            'message' => $request->message,
        ]);

        Mail::send('emails.quote', ['contact' => $contact], function ($m) use ($contact) {
            $m->from('admin@goldcheers.com.my', 'Gold Cheers Website');
            $m->replyTo($contact->email, $contact->full_name);
            $m->to('admin@goldcheers.com.my', 'Admin')
            ->subject('New Service Quote Request from ' . $contact->full_name);
        });

        Notification::create([
            'type' => 'quote',
            'title' => 'New Quote Request Received',
            'message' => $contact->full_name . ' sent a new quote request: ',
            'link' => route('admin.contacts.show', $contact->id),
            'is_read' => false,
        ]);

        return back()->with('success', 'Your quote request has been submitted successfully!');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show($slug)
    {
        // return view('frontend.services.show', [
        //     'service' => $service,
        // ]);

        $service = Service::where('service_slug', $slug)
                    ->firstOrFail();

        return view('frontend.services.show', [
            'service' => $service,
            'title' => $service->service_title,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}

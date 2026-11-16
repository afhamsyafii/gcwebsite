<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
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
        $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'required|string|max:20',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:10000',
        ]);

        // Save to database
        $contact = Contact::create($request->only(['full_name', 'email', 'phone', 'subject', 'message']));

        // Send email notification
        Mail::send('emails.contact', ['contact' => $contact], function ($m) use ($contact) {
            $m->from('admin@goldcheers.com.my', 'Gold Cheers Website');
            $m->replyTo($contact->email, $contact->full_name);
            $m->to('admin@goldcheers.com.my', 'Admin')
                ->subject('New Contact Message from '.$contact->full_name.': '.$contact->subject);
        });

        Notification::create([
            'type' => 'contact',
            'title' => 'New Mail Received',
            'message' => $contact->full_name.' sent a new message: ',
            'link' => route('admin.contacts.show', $contact->id),
            'is_read' => false,
        ]);

        return back()->with('success', 'Your message has been sent successfully!');
    }

    public function quote(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'required|string|max:20',
            'message' => 'required|string|max:10000',
        ]);

        // Here you can handle the quote request, e.g., save it to the database or send an email

        return back()->with('success', 'Your quote request has been submitted successfully!');
    }
}

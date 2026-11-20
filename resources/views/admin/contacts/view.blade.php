<x-admin-layout>
    <main id="main" class="main">

        <div class="pagetitle">
            <h1>Contact Message</h1>
        </div>

        <section class="section">
            <div class="card shadow-sm">
                
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Message Details</h5>
                    <a href="{{ route('admin.contacts.index') }}" class="btn btn-sm btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back
                    </a>
                </div>

                <div class="card-body p-4">

                    <div class="row mb-3">
                        <div class="col-md-3 fw-bold text-muted">
                            <i class="bi bi-person"></i> Name
                        </div>
                        <div class="col-md-9">
                            {{ $contact->full_name }}
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-3 fw-bold text-muted">
                            <i class="bi bi-envelope"></i> Email
                        </div>
                        <div class="col-md-9">
                            @if($emailLink = \App\Support\ContactLinks::email($contact->email))<a href="{{ $emailLink }}">{{ $contact->email }}</a>@else{{ $contact->email }}@endif
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-3 fw-bold text-muted">
                            <i class="bi bi-telephone"></i> Phone
                        </div>
                        <div class="col-md-9">
                            {{ $contact->phone }}
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-3 fw-bold text-muted">
                            <i class="bi bi-chat-left-text"></i> Subject
                        </div>
                        <div class="col-md-9">
                            {{ $contact->subject }}
                        </div>
                    </div>

                    @if($contact->receipt)<p>Email notification: <strong>{{ $contact->receipt->mail_status }}</strong>. The message is accepted independently of email delivery.</p>
                    @if($contact->receipt->service)<p>Requested service: {{ $contact->receipt->service->service_title }}</p>@endif
                    @endif
                    <hr>

                    <div class="mb-2 fw-bold text-muted">
                        <i class="bi bi-chat-dots"></i> Message
                    </div>

                    <div class="p-3 border rounded bg-light">
                        {{ $contact->message }}
                    </div>

                </div>

            </div>
        </section>

    </main>
</x-admin-layout>
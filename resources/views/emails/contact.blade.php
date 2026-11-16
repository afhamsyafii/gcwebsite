<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Contact Message</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f7f7f7;
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }
        .email-header {
            background-color: #0d6efd; /* Bootstrap primary color */
            color: #fff;
            padding: 20px;
            text-align: center;
        }
        .email-body {
            padding: 20px;
        }
        .email-body h2 {
            color: #0d6efd;
            margin-top: 0;
        }
        .email-body p {
            margin: 8px 0;
        }
        .email-body strong {
            color: #000;
        }
        .email-footer {
            background-color: #f1f1f1;
            color: #666;
            text-align: center;
            padding: 15px;
            font-size: 12px;
        }
        .divider {
            border: none;
            border-top: 1px solid #ddd;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <h1>Gold Cheers Website</h1>
        </div>
        <div class="email-body">
            <h2>New Contact Message</h2>
            <p><strong>Name:</strong> {{ $contact->full_name }}</p>
            <p><strong>Email:</strong> {{ $contact->email }}</p>
            <p><strong>Phone:</strong> {{ $contact->phone }}</p>
            <p><strong>Subject:</strong> {{ $contact->subject }}</p>
            <p><strong>Message:</strong></p>
            <p style="padding: 10px; background-color: #f9f9f9; border-radius: 5px;">{{ $contact->message }}</p>

            <hr class="divider">

            <p>This message was sent from the <strong>Gold Cheers</strong> website contact form.</p>
        </div>
        <div class="email-footer">
            &copy; {{ date('Y') }} Gold-Cheers Holding (M) Sdn. Bhd. All rights reserved.
        </div>
    </div>
</body>
</html>

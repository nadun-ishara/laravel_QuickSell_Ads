<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent to new staff: the button opens the page where they create their password. */
class StaffInvitationMail extends Mailable
{
    public function __construct(public User $member)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'You are invited to the QuickSell staff');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.staff-invitation',
            text: 'emails.staff-invitation-text',
            with: ['url' => $this->member->invitationUrl()],
        );
    }
}

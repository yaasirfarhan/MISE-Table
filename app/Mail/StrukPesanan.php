<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// [Tugas 5] Email struk digital. Isinya disusun StrukService::untukPembayaran(),
// Mailable ini hanya membungkusnya menjadi email (subjek + template).
class StrukPesanan extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly array $struk)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Struk {$this->struk['nomor_struk']} · {$this->struk['kantin']}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.struk', with: ['s' => $this->struk]);
    }
}

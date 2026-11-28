<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StrukPesanan extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public array $struk)
    {
        $this->afterCommit();   // jangan kirim sebelum transaksi database selesai
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Struk pesanan '.$this->struk['nomor'].' · Mise Table');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.struk', with: [
            's' => $this->struk,
            'urlStatus' => url('/pesanan/'.$this->struk['token']),
        ]);
    }
}
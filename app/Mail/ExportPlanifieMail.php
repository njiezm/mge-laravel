<?php

namespace App\Mail;

use App\Models\ExportPlanifie;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ExportPlanifieMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly ExportPlanifie $export,
        public readonly string $contenu,
        public readonly string $nomFichier,
        public readonly string $mime,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'MG Planner — '.$this->export->nom);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.export-planifie');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->contenu, $this->nomFichier)->withMime($this->mime)];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormSubmission extends Model
{
    protected $table = 'form_submissions';

    protected $guarded = [];

    /**
     * Mailto link for replying to the sender. The original message is quoted
     * in the body so the reply has a reference of what they wrote.
     */
    public function replyMailtoUrl(): ?string
    {
        $email = trim((string) $this->email);

        if ($email === '') {
            return null;
        }

        return 'mailto:'.$email
            .'?subject='.rawurlencode($this->replySubject())
            .'&body='.rawurlencode($this->replyBody());
    }

    public function replySubject(): string
    {
        return 'Re: your message to '.config('site.name');
    }

    public function replyBody(): string
    {
        $name = $this->name ?: 'Unknown sender';
        $from = $this->email ? $name.' <'.$this->email.'>' : $name;

        $lines = preg_split('/\r\n|\r|\n/', trim((string) $this->message)) ?: [];
        $quoted = implode("\r\n", array_map(
            fn (string $line): string => $line === '' ? '>' : '> '.$line,
            $lines
        ));

        $headers = [
            '---------- Original message ----------',
            'From: '.$from,
        ];

        if ($sent = $this->created_at?->format('F j, Y \a\t H:i')) {
            $headers[] = 'Sent: '.$sent;
        }

        // CRLF keeps the quoted block readable across mail clients (Outlook, Apple Mail, Gmail).
        return "\r\n\r\n".implode("\r\n", $headers)."\r\n\r\n".$quoted."\r\n";
    }
}

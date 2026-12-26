<?php

namespace Minoru\Laravel\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Models\FormResponse;

class FormResponseCreatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $formClass,
        public FormResponse $response,
    ) {}

    public function envelope(): Envelope
    {
        $definition = FormDefinition::forClass($this->formClass);
        $from = ($this->formClass)::mailFrom();
        $fromName = ($this->formClass)::mailFromName();
        $replyTo = ($this->formClass)::mailReplyTo($this->response);

        $envelope = new Envelope(
            subject: ($this->formClass)::mailSubject($this->response),
        );

        if (is_array($from)) {
            $from = $from[0] ?? null;
        }

        if (is_string($from) && $from !== '') {
            $envelope->from(new Address($from, $fromName));
        }

        if (is_string($replyTo) && $replyTo !== '') {
            $envelope->replyTo($replyTo);
        }

        return $envelope;
    }

    public function content(): Content
    {
        $definition = FormDefinition::forClass($this->formClass);
        $rows = [];

        foreach ($definition->fields() as $field) {
            $value = $this->response->field($field->name);
            $row = [
                'label' => $field->label,
                'value' => $this->displayValue($value),
            ];

            if ($field->isFile() && is_array($value) && isset($value['path']) && $this->response->id) {
                $row['url'] = route('minoru.forms.responses.files.download', [
                    'form' => $definition->slug(),
                    'response' => $this->response->id,
                    'field' => $field->name,
                ]);
            }

            $rows[] = $row;
        }

        $rows[] = [
            'label' => 'Submitted at',
            'value' => optional($this->response->created_at)?->toDateTimeString(),
        ];
        $rows[] = [
            'label' => 'IP address',
            'value' => $this->response->ip_address ?: '—',
        ];

        return new Content(
            markdown: ($this->formClass)::mailView(),
            with: [
                'title' => $definition->title(),
                'rows' => $rows,
            ],
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $definition = FormDefinition::forClass($this->formClass);
        $attachments = [];
        $limit = (int) config('minoru.forms.max_attachment_bytes', 5 * 1024 * 1024);

        foreach ($definition->fields() as $field) {
            if (! $field->isFile()) {
                continue;
            }

            foreach ($this->fileEntries($this->response->field($field->name)) as $file) {
                if (($file['size'] ?? 0) > $limit) {
                    continue;
                }

                if (! Storage::disk($file['disk'])->exists($file['path'])) {
                    continue;
                }

                $attachments[] = Attachment::fromStorageDisk($file['disk'], $file['path'])
                    ->as($file['original_name'] ?? basename($file['path']))
                    ->withMime($file['mime'] ?? 'application/octet-stream');
            }
        }

        return $attachments;
    }

    protected function displayValue(mixed $value): string
    {
        if (is_array($value) && isset($value['original_name'])) {
            return (string) $value['original_name'];
        }

        if (is_array($value)) {
            return collect($value)->map(fn ($item) => $this->displayValue($item))->implode(', ');
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        return $value === null || $value === '' ? '—' : (string) $value;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function fileEntries(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        if (isset($value['path'])) {
            return [$value];
        }

        return array_values(array_filter($value, 'is_array'));
    }
}

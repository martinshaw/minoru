<?php

namespace Minoru\Laravel\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Models\FormResponse;

class FormMailer
{
    public function forward(FormDefinition $definition, FormResponse $response): void
    {
        $class = $definition->class;

        if (! $class::shouldForwardResponse($response)) {
            return;
        }

        $to = $class::mailTo();

        if ($to === null || $to === '' || $to === []) {
            return;
        }

        try {
            $mailableClass = $class::mailMailable();
            $mailable = new $mailableClass($class, $response);

            $pending = Mail::to($to);

            if (config('minoru.forms.mail.queue', true)) {
                $pending->queue($mailable);

                return;
            }

            $pending->sendNow($mailable);
        } catch (\Throwable $exception) {
            Log::error('Minoru failed to forward a form response.', [
                'form' => $definition->slug(),
                'response_id' => $response->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}

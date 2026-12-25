<?php

namespace Minoru\Laravel\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Forms\SchemaField;
use Minoru\Laravel\Models\FormResponse;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponseExporter
{
    /**
     * @param  Builder<FormResponse>  $query
     */
    public function download(FormDefinition $definition, Builder $query, string $format): StreamedResponse
    {
        $format = $format === 'xlsx' ? 'xlsx' : 'csv';
        $filename = $definition->name().'-responses-'.now()->format('Y-m-d').'.'.$format;

        if ($format === 'xlsx') {
            return $this->downloadXlsx($definition, $query, $filename);
        }

        return $this->downloadCsv($definition, $query, $filename);
    }

    /**
     * @return list<string>
     */
    public function headings(FormDefinition $definition): array
    {
        $headings = ['ID', 'Created'];

        foreach ($definition->fields() as $field) {
            $headings[] = $this->safe($field->label);
        }

        return $headings;
    }

    /**
     * @return list<string>
     */
    public function row(FormDefinition $definition, FormResponse $response): array
    {
        $row = [
            (string) $response->getKey(),
            $this->createdAt($response),
        ];

        foreach ($definition->fields() as $field) {
            $row[] = $this->safe($this->displayValue($field, $response->field($field->name)));
        }

        return $row;
    }

    /**
     * @param  Builder<FormResponse>  $query
     */
    protected function downloadCsv(FormDefinition $definition, Builder $query, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($definition, $query): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $this->headings($definition));

            $query->clone()->lazy()->each(function (FormResponse $response) use ($definition, $handle): void {
                fputcsv($handle, $this->row($definition, $response));
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  Builder<FormResponse>  $query
     */
    protected function downloadXlsx(FormDefinition $definition, Builder $query, string $filename): StreamedResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'minoru-export-');

        if ($path === false) {
            abort(500, 'Could not create the export file.');
        }

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($this->headings($definition)));

        $query->clone()->lazy()->each(function (FormResponse $response) use ($definition, $writer): void {
            $writer->addRow(Row::fromValues($this->row($definition, $response)));
        });

        $writer->close();

        return response()->streamDownload(function () use ($path): void {
            readfile($path);
            @unlink($path);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    protected function createdAt(FormResponse $response): string
    {
        if ($response->created_at === null) {
            return '';
        }

        return Carbon::parse($response->created_at)
            ->timezone(config('app.timezone'))
            ->format('Y-m-d H:i:s');
    }

    protected function displayValue(SchemaField $field, mixed $state): string
    {
        if ($state === null || $state === '') {
            return '';
        }

        if (is_bool($state)) {
            return $state ? 'Yes' : 'No';
        }

        if ($field->isFile()) {
            return $this->fileLabel($state);
        }

        if ($field->options && is_scalar($state)) {
            return $field->options[(string) $state] ?? (string) $state;
        }

        if (is_scalar($state)) {
            return (string) $state;
        }

        return json_encode($state) ?: '';
    }

    protected function fileLabel(mixed $state): string
    {
        if (is_array($state) && isset($state['original_name'])) {
            return (string) $state['original_name'];
        }

        if (! is_array($state) || ! array_is_list($state)) {
            return '';
        }

        $names = [];

        foreach ($state as $file) {
            if (is_array($file) && isset($file['original_name'])) {
                $names[] = (string) $file['original_name'];
            }
        }

        return implode(', ', $names);
    }

    protected function safe(string $value): string
    {
        if ($value === '') {
            return $value;
        }

        if (in_array($value[0], ['-', '+'], true) && is_numeric($value)) {
            return $value;
        }

        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}

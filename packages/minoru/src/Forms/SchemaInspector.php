<?php

namespace Minoru\Laravel\Forms;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Str;

class SchemaInspector
{
    /**
     * @param  list<mixed>  $schema
     * @return list<SchemaField>
     */
    public function fields(array $schema): array
    {
        $fields = [];

        foreach ($this->flatten($schema) as $component) {
            if (! $component instanceof Field) {
                continue;
            }

            $fields[] = $this->describe($component);
        }

        return $fields;
    }

    /**
     * @param  list<mixed>  $schema
     * @return list<Component>
     */
    public function flatten(array $schema): array
    {
        $components = [];

        foreach ($schema as $item) {
            if (! $item instanceof Component) {
                continue;
            }

            $components[] = $item;

            if ($item instanceof Field || ! method_exists($item, 'getDefaultChildComponents')) {
                continue;
            }

            $children = $item->getDefaultChildComponents();

            if (is_array($children)) {
                $components = array_merge($components, $this->flatten($children));
            }
        }

        return $components;
    }

    public function describe(Field $field): SchemaField
    {
        $type = $this->type($field);
        $required = method_exists($field, 'isRequired') ? (bool) $field->isRequired() : false;
        $label = $field->getLabel();
        $label = is_string($label) && $label !== '' ? $label : Str::headline($field->getName());

        $rules = [];

        if ($required) {
            $rules[] = 'required';
        } else {
            $rules[] = 'nullable';
        }

        $options = null;
        $accepted = null;
        $maxSize = null;
        $multiple = false;

        if ($field instanceof TextInput) {
            $rules[] = $field->isEmail() ? 'email' : ($field->isNumeric() ? 'numeric' : 'string');
            if (method_exists($field, 'getMaxLength') && $field->getMaxLength()) {
                $rules[] = 'max:'.$field->getMaxLength();
            }
        } elseif ($field instanceof Textarea) {
            $rules[] = 'string';
        } elseif ($field instanceof Select || $field instanceof Radio) {
            $options = $this->normalizeOptions($field->getOptions());
            $rules[] = 'string';
            if ($options !== []) {
                $rules[] = 'in:'.implode(',', array_keys($options));
            }
        } elseif ($field instanceof Checkbox || $field instanceof Toggle) {
            $rules[] = 'boolean';
        } elseif ($field instanceof DateTimePicker || $field instanceof DatePicker) {
            $rules[] = 'date';
        } elseif ($field instanceof FileUpload) {
            $multiple = method_exists($field, 'isMultiple') && $field->isMultiple();
            $accepted = $field->getAcceptedFileTypes();
            $maxSize = $field->getMaxSize();
            $rules = array_values(array_filter($rules, fn (string $rule) => $rule !== 'nullable'));
            $rules[] = $required ? 'required' : 'nullable';
            $rules[] = $multiple ? 'array' : 'file';
            if (! $multiple && $accepted) {
                $rules[] = 'mimetypes:'.implode(',', $accepted);
            }
            if (! $multiple && $maxSize) {
                $rules[] = 'max:'.$maxSize;
            }
        } else {
            $rules[] = 'string';
        }

        return new SchemaField(
            name: $field->getName(),
            type: $type,
            label: $label,
            required: $required,
            rules: $rules,
            options: $options,
            acceptedFileTypes: $accepted,
            maxSizeKb: $maxSize,
            multiple: $multiple,
        );
    }

    protected function type(Field $field): string
    {
        return match (true) {
            $field instanceof TextInput && $field->isEmail() => 'email',
            $field instanceof TextInput && $field->isNumeric() => 'number',
            $field instanceof TextInput => 'text',
            $field instanceof Textarea => 'textarea',
            $field instanceof Select => 'select',
            $field instanceof Radio => 'radio',
            $field instanceof Checkbox => 'checkbox',
            $field instanceof Toggle => 'toggle',
            $field instanceof DateTimePicker => 'datetime',
            $field instanceof DatePicker => 'date',
            $field instanceof FileUpload => 'file',
            default => 'text',
        };
    }

    /**
     * @param  array<mixed>  $options
     * @return array<string, string>
     */
    protected function normalizeOptions(array $options): array
    {
        $normalized = [];

        foreach ($options as $value => $label) {
            if (is_array($label)) {
                foreach ($label as $nestedValue => $nestedLabel) {
                    $normalized[(string) $nestedValue] = (string) $nestedLabel;
                }

                continue;
            }

            $normalized[(string) $value] = (string) $label;
        }

        return $normalized;
    }
}

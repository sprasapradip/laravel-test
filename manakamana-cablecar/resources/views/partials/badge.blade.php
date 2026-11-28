@php
    $isEnum = $status instanceof \BackedEnum;
    $value = $isEnum ? $status->value : (string) $status;
    $label = $isEnum && method_exists($status, 'label') ? $status->label() : ucfirst(str_replace('_', ' ', $value));
@endphp
<span class="badge badge-{{ $value }}">{{ $label }}</span>

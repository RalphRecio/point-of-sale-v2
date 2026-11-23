@props(['builder'])

<div {{ $attributes }}>
    {{ $slot }}
    {{ $table ?? $builder->table(['class'=>$attributes['class']]) }}
</div>

@push('scripts')
    {{ $builder->scripts() }}
    
@endpush
<h1>{{ $heading }}</h1>

<p>Subject: {{ class_basename($alertSubject) }} #{{ $alertSubject->getKey() }}</p>

@if (count($context))
    <ul>
        @foreach ($context as $key => $value)
            @unless ($key === 'to')
                <li><strong>{{ $key }}:</strong> {{ is_scalar($value) ? $value : json_encode($value) }}</li>
            @endunless
        @endforeach
    </ul>
@endif

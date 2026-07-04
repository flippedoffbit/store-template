<div>
    @foreach ($this->sections as $section)
        @include("theme::sections.{$section->type->value}", ['section' => $section])
    @endforeach
</div>

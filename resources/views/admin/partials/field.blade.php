{{-- Vars: name,id,type,label,value,help,opts,removeName,fileName --}}
<div class="field f-{{ $type }}">
    @if($type === 'toggle')
        <label class="switch">
            <input type="hidden" name="{{ $name }}" value="0">
            <input type="checkbox" name="{{ $name }}" value="1" @checked((string) $value === '1' || $value === true || $value === 1)>
            <i></i><span>{{ $label }}</span>
        </label>
    @else
        <label for="{{ $id }}">{{ $label }}@if(!empty($opts['required'])) <em>*</em>@endif</label>

        @switch($type)
            @case('textarea')
                <textarea id="{{ $id }}" name="{{ $name }}" rows="3">{{ $value }}</textarea>
                @break
            @case('html')
                <textarea id="{{ $id }}" name="{{ $name }}" rows="10" class="mono" spellcheck="false">{{ $value }}</textarea>
                <div class="toolbar">
                    @foreach(['<h2>' => 'H2', '<h3>' => 'H3', '<p>' => 'P', '<strong>' => 'Bold', '<em>' => 'Italic', '<ul>' => 'List', '<a>' => 'Link', '<img>' => 'Image'] as $tag => $lab)
                        <button type="button" data-tag="{{ $tag }}" data-target="{{ $id }}">{{ $lab }}</button>
                    @endforeach
                </div>
                @break
            @case('lines')
                <textarea id="{{ $id }}" name="{{ $name }}" rows="5" class="mono">{{ $value }}</textarea>
                @break
            @case('select')
                <select id="{{ $id }}" name="{{ $name }}">
                    @foreach(($opts['options'] ?? []) as $k => $lab)
                        <option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $lab }}</option>
                    @endforeach
                </select>
                @break
            @case('parent')
                <select id="{{ $id }}" name="{{ $name }}">
                    <option value="">— None (top level) —</option>
                    @foreach(($parents ?? []) as $p)
                        <option value="{{ $p->id }}" @selected((string) $value === (string) $p->id)>{{ $p->label }}</option>
                    @endforeach
                </select>
                @break
            @case('color')
                <div class="color"><input type="color" value="{{ $value }}" oninput="this.nextElementSibling.value=this.value"><input id="{{ $id }}" type="text" name="{{ $name }}" value="{{ $value }}" oninput="this.previousElementSibling.value=this.value" maxlength="9"></div>
                @break
            @case('image')
                <div class="imgfield">
                    @if($value)<div class="thumb"><img src="{{ img($value) }}" alt=""><label class="rm"><input type="checkbox" name="{{ $removeName }}" value="1"> Remove</label></div>@endif
                    <input id="{{ $id }}" type="file" name="{{ $fileName }}" accept="image/*">
                </div>
                @break
            @case('number')
                <input id="{{ $id }}" type="number" name="{{ $name }}" value="{{ $value }}">
                @break
            @case('date')
                <input id="{{ $id }}" type="date" name="{{ $name }}" value="{{ $value instanceof \Carbon\Carbon ? $value->format('Y-m-d') : $value }}">
                @break
            @default
                <input id="{{ $id }}" type="text" name="{{ $name }}" value="{{ $value }}">
        @endswitch
    @endif
    @if(!empty($help))<small>{{ $help }}</small>@endif
    @if($type === 'lines' && str_contains(strtolower($label), '|'))<small>Separate the parts of each line with a “|” character.</small>@endif
</div>

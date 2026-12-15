@extends('adminlte::page')
@section('title', $cfg['title'])
@section('content_header')<h1>{{ $item ? 'تعديل' : 'إضافة' }} — {{ $cfg['title'] }}</h1>@stop
@section('content')
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    <div class="card"><div class="card-body">
    <form method="POST" action="{{ $item ? route('erp.update', [$resource, $item->id]) : route('erp.store', $resource) }}">
        @csrf
        @if($item) @method('PUT') @endif
        <div class="row">
        @foreach($cfg['fields'] as $field)
            @php $value = old($field['name'], $item?->{$field['name']} ?? ''); @endphp
            <div class="col-md-6 mb-3">
                <label class="form-label">{{ $field['label'] }} @if(!empty($field['required']))<span class="text-danger">*</span>@endif</label>
                @if($field['type'] === 'select')
                    <select name="{{ $field['name'] }}" class="form-select">
                        <option value="">— اختر —</option>
                        @foreach($field['options'] as $v => $label)
                        <option value="{{ $v }}" @selected((string) $value === (string) $v)>{{ $label }}</option>
                        @endforeach
                    </select>
                @elseif($field['type'] === 'relation')
                    <select name="{{ $field['name'] }}" class="form-select">
                        <option value="">— اختر —</option>
                        @foreach($field['model']::orderBy($field['display'])->limit(1000)->get() as $option)
                        <option value="{{ $option->id }}" @selected((string) $value === (string) $option->id)>{{ $option->{$field['display']} }} @if($option->code)({{ $option->code }})@endif</option>
                        @endforeach
                    </select>
                @elseif($field['type'] === 'textarea')
                    <textarea name="{{ $field['name'] }}" class="form-control" rows="3">{{ $value }}</textarea>
                @elseif($field['type'] === 'boolean')
                    <div class="form-check form-switch">
                        <input type="checkbox" name="{{ $field['name'] }}" value="1" class="form-check-input" @checked($value)>
                    </div>
                @else
                    <input type="{{ $field['type'] === 'money' || $field['type'] === 'number' ? 'number' : $field['type'] }}"
                           step="{{ $field['type'] === 'money' ? '0.01' : 'any' }}"
                           name="{{ $field['name'] }}" value="{{ $field['type'] === 'password' ? '' : $value }}" class="form-control">
                @endif
            </div>
        @endforeach
        </div>
        <button class="btn btn-primary">حفظ</button>
        <a href="{{ route('erp.index', $resource) }}" class="btn btn-secondary">رجوع</a>
    </form>
    </div></div>
@stop

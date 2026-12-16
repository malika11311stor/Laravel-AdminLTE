@extends('adminlte::page')
@section('title', $cfg['title'])
@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>{{ $cfg['title'] }}</h1>
        <div>
            <a href="{{ route('erp.export', $resource) }}" class="btn btn-success btn-sm">تصدير Excel</a>
            @if(!empty($cfg['importable']) && auth()->user()->hasAnyRole($cfg['write_roles']))
            <form action="{{ route('erp.import', $resource) }}" method="POST" enctype="multipart/form-data" class="d-inline">
                @csrf
                <label class="btn btn-info btn-sm mb-0">استيراد Excel/CSV <input type="file" name="file" accept=".xlsx,.csv" hidden onchange="this.form.submit()"></label>
            </form>
            @endif
            @if(empty($cfg['readonly']) && auth()->user()->hasAnyRole($cfg['write_roles']))
            <a href="{{ route('erp.create', $resource) }}" class="btn btn-primary btn-sm">إضافة جديد</a>
            @endif
        </div>
    </div>
@stop
@section('content')
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4"><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="بحث..."></div>
                @foreach($cfg['filters'] ?? [] as $filter => $options)
                <div class="col-md-3">
                    <select name="{{ $filter }}" class="form-select">
                        <option value="">الكل</option>
                        @foreach($options as $value => $label)
                        <option value="{{ $value }}" @selected(request($filter) == $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @endforeach
                <div class="col-md-2"><button class="btn btn-secondary w-100">تصفية</button></div>
            </form>
            <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead><tr>
                    @foreach($cfg['columns'] as $label)<th>{{ $label }}</th>@endforeach
                    <th>إجراءات</th>
                </tr></thead>
                <tbody>
                @forelse($items as $item)
                    <tr>
                    @foreach(array_keys($cfg['columns']) as $col)
                        @php $value = data_get($item, $col); @endphp
                        <td>
                        @if($col === 'status' && $resource === 'orders')
                            <span class="badge bg-primary">{{ \App\Support\Erp::label(\App\Support\Erp::orderStatuses(), $value) }}</span>
                        @elseif(is_bool($value))
                            {{ $value ? 'نعم' : 'لا' }}
                        @elseif(is_numeric($value) && str_contains($col, 'amount') || str_contains($col, 'fee') || str_contains($col, 'value') || str_contains($col, 'cost'))
                            {{ \App\Support\Money::format((string) $value) }}
                        @else
                            {{ $value }}
                        @endif
                        </td>
                    @endforeach
                        <td class="text-nowrap">
                            @if($resource === 'orders')
                            <form action="{{ route('orders.status', $item->id) }}" method="POST" class="d-inline">
                                @csrf
                                <select name="status" class="form-select form-select-sm d-inline w-auto" onchange="this.form.submit()">
                                    @foreach(\App\Support\Erp::orderStatuses() as $value => $label)
                                    <option value="{{ $value }}" @selected($item->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </form>
                            @endif
                            @if(empty($cfg['readonly']) && auth()->user()->hasAnyRole($cfg['write_roles']))
                            <a href="{{ route('erp.edit', [$resource, $item->id]) }}" class="btn btn-warning btn-sm">تعديل</a>
                            <form action="{{ route('erp.destroy', [$resource, $item->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد الحذف؟')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm">حذف</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($cfg['columns']) + 1 }}" class="text-center">لا توجد بيانات</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            {{ $items->links() }}
        </div>
    </div>
@stop

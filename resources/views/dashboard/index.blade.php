@extends('adminlte::page')
@section('title', 'لوحة التحكم')
@section('content_header')<h1>لوحة التحكم — نظام إدارة التوصيل</h1>@stop
@section('content')
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($demoMode)
    <div class="alert alert-warning d-flex justify-content-between align-items-center">
        <span>وضع التجربة مفعّل: توجد بيانات تجريبية في النظام.</span>
        @role('Admin')
        <form action="{{ route('demo.clear') }}" method="POST" onsubmit="return confirm('مسح كل بيانات التجربة؟ البيانات الحقيقية لن تتأثر.')">
            @csrf <button class="btn btn-danger btn-sm">مسح بيانات التجربة</button>
        </form>
        @endrole
    </div>
    @elseif(auth()->user()->hasRole('Admin'))
    <div class="alert alert-info d-flex justify-content-between align-items-center">
        <span>النظام فاضي وجاهز للشغل الحقيقي. يمكنك توليد بيانات تجربة للاختبار.</span>
        <form action="{{ route('demo.seed') }}" method="POST" class="d-flex gap-2">
            @csrf
            <input type="number" name="count" value="5000" min="1" max="20000" class="form-control form-control-sm" style="width:110px">
            <button class="btn btn-primary btn-sm">توليد بيانات تجربة</button>
        </form>
    </div>
    @endif

    <div class="row">
        @php
            $cards = [
                ['إجمالي الطلبات', $kpis['total_orders'], 'bg-primary'],
                ['طلبات مسلّمة', $kpis['delivered'], 'bg-success'],
                ['نسبة التسليم', $kpis['delivery_rate'] . '%', 'bg-info'],
                ['مرتجعات', $kpis['returned'], 'bg-danger'],
                ['إجمالي الإيرادات', \App\Support\Money::format($kpis['revenue']), 'bg-success'],
                ['إجمالي المصروفات', \App\Support\Money::format($kpis['expenses']), 'bg-warning'],
                ['صافي الربح', \App\Support\Money::format($kpis['net_profit']), 'bg-primary'],
                ['تنبيهات مفتوحة', $kpis['open_alerts'], 'bg-danger'],
                ['صافي الخزنة', \App\Support\Money::format($kpis['treasury_net']), 'bg-secondary'],
            ];
        @endphp
        @foreach($cards as [$label, $value, $color])
        <div class="col-lg-3 col-md-4 col-6">
            <div class="small-box {{ $color }}">
                <div class="inner"><h3>{{ $value }}</h3><p>{{ $label }}</p></div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-md-6"><div class="card"><div class="card-header">توزيع حالات الطلبات</div><div class="card-body"><canvas id="statusChart" height="220"></canvas></div></div></div>
        <div class="col-md-6"><div class="card"><div class="card-header">طرق الدفع</div><div class="card-body"><canvas id="paymentChart" height="220"></canvas></div></div></div>
        <div class="col-md-6"><div class="card"><div class="card-header">طلبات آخر 7 أيام</div><div class="card-body"><canvas id="weekOrdersChart" height="220"></canvas></div></div></div>
        <div class="col-md-6"><div class="card"><div class="card-header">الإيراد مقابل المصروفات — آخر 7 أيام</div><div class="card-body"><canvas id="weekMoneyChart" height="220"></canvas></div></div></div>
    </div>

    <div class="row">
        <div class="col-md-6"><div class="card"><div class="card-header">أداء المناديب</div><div class="card-body table-responsive">
            <table class="table table-striped"><thead><tr><th>المندوب</th><th>طلبات</th><th>مسلّم</th><th>مرتجع</th><th>محصّل</th><th>نسبة التسليم</th></tr></thead><tbody>
            @forelse($drivers as $driver)
                <tr><td>{{ $driver->name }}</td><td>{{ $driver->orders_count }}</td><td>{{ $driver->delivered_count }}</td><td>{{ $driver->returned_count }}</td><td>{{ \App\Support\Money::format((string) $driver->collected_sum) }}</td><td>{{ $driver->orders_count ? round($driver->delivered_count / $driver->orders_count * 100, 1) : 0 }}%</td></tr>
            @empty<tr><td colspan="6" class="text-center">لا توجد بيانات</td></tr>@endforelse
            </tbody></table></div></div></div>
        <div class="col-md-6"><div class="card"><div class="card-header">أداء التجار</div><div class="card-body table-responsive">
            <table class="table table-striped"><thead><tr><th>التاجر</th><th>طلبات</th><th>مسلّم</th><th>مرتجع</th><th>إيرادات</th><th>مدفوع</th></tr></thead><tbody>
            @forelse($merchants as $merchant)
                <tr><td>{{ $merchant->name }}</td><td>{{ $merchant->orders_count }}</td><td>{{ $merchant->delivered_count }}</td><td>{{ $merchant->returned_count }}</td><td>{{ \App\Support\Money::format((string) $merchant->revenue_sum) }}</td><td>{{ \App\Support\Money::format((string) $merchant->paid_amount) }}</td></tr>
            @empty<tr><td colspan="6" class="text-center">لا توجد بيانات</td></tr>@endforelse
            </tbody></table></div></div></div>
    </div>
@stop
@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.6.3/dist/chart.umd.min.js"></script>
<script>
const statusData = @json($statusChart);
const paymentData = @json($paymentChart);
const weekData = @json($weekChart);
const colors = ['#0d6efd','#6c757d','#fd7e14','#198754','#ffc107','#dc3545','#6f42c1','#20c997'];
new Chart(document.getElementById('statusChart'), {type:'doughnut', data:{labels:statusData.labels, datasets:[{data:statusData.data, backgroundColor:colors}]}});
new Chart(document.getElementById('paymentChart'), {type:'doughnut', data:{labels:paymentData.labels, datasets:[{data:paymentData.data, backgroundColor:colors}]}});
new Chart(document.getElementById('weekOrdersChart'), {type:'bar', data:{labels:weekData.labels, datasets:[{label:'طلبات', data:weekData.orders, backgroundColor:'#0d6efd'}]}});
new Chart(document.getElementById('weekMoneyChart'), {type:'line', data:{labels:weekData.labels, datasets:[{label:'إيراد', data:weekData.revenue, borderColor:'#198754', fill:false},{label:'مصروفات', data:weekData.expenses, borderColor:'#dc3545', fill:false}]}});
</script>
@stop

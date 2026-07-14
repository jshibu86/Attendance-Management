@extends('layouts.app')
@section('title','Dashboard')
@section('content')
<div class="row g-3 mb-4">
@foreach([['Total Employees',$totalEmployees,'bx-group'],['Present Today',$presentToday,'bx-check-circle'],['Absent Today',$absentToday,'bx-x-circle'],['On Leave',$onLeaveToday,'bx-calendar-minus'],['Pending Requests',$pendingRequests,'bx-hourglass']] as $card)
<div class="col-md"><div class="metric"><i class="bx {{ $card[2] }}"></i><span>{{ $card[0] }}</span><strong>{{ $card[1] }}</strong></div></div>
@endforeach
</div>
<div class="row g-4">
<div class="col-lg-4"><div class="panel"><h2>Attendance Overview</h2><div id="overview"></div></div></div>
<div class="col-lg-8"><div class="panel"><h2>Monthly Trend</h2><div id="trend"></div></div></div>
<div class="col-lg-6"><div class="panel"><h2>Late Arrivals</h2><div id="late"></div></div></div>
<div class="col-lg-6"><div class="panel"><h2>Department Comparison</h2><div id="departments"></div></div></div>
<div class="col-lg-6"><div class="panel"><h2>Leave Usage</h2><div id="leaveUsage"></div></div></div>
</div>
@endsection
@push('scripts')
<script>
fetch('{{ route('dashboard.charts') }}').then(r=>r.json()).then(data=>{
new ApexCharts(document.querySelector('#overview'),{chart:{type:'donut'},series:data.overview.series,labels:data.overview.labels}).render();
new ApexCharts(document.querySelector('#trend'),{chart:{type:'line'},series:[{name:'Present %',data:data.trend}],xaxis:{type:'datetime'},yaxis:{max:100}}).render();
new ApexCharts(document.querySelector('#late'),{chart:{type:'bar'},series:[{name:'Late count',data:data.late}]}).render();
new ApexCharts(document.querySelector('#departments'),{chart:{type:'bar',stacked:true},series:[{name:'Present %',data:data.departments.map(d=>d.present)},{name:'Late',data:data.departments.map(d=>d.late)},{name:'Absent',data:data.departments.map(d=>d.absent)}],xaxis:{categories:data.departments.map(d=>d.department)}}).render();
new ApexCharts(document.querySelector('#leaveUsage'),{chart:{type:'pie'},series:data.leaveUsage.map(x=>x.y),labels:data.leaveUsage.map(x=>x.x)}).render();
});
</script>
@endpush
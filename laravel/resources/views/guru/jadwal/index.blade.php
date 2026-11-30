@extends('layouts.guru')

@section('page_title', 'Jadwal Pelajaran')

@section('content')
<div class="space-y-5 pb-6">
    @include('guru.jadwal._summary')
    @include('guru.jadwal._day_tabs')
    @include('guru.jadwal._schedule_list')
    @include('guru.jadwal._notes')
</div>

@include('guru.jadwal._scripts')
@endsection

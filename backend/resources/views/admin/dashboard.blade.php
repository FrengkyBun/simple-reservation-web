@extends('layouts.admin')

@section('content')
<div class="container-fluid">
  <div class="page-title">
    <div class="row">
      <div class="col-xl-4 col-sm-7 box-col-3">
        <h3>Dashboard</h3>
      </div>
      <div class="col-5 d-none d-xl-block">
        
      </div>
      <div class="col-xl-3 col-sm-5 box-col-4">
        <ol class="breadcrumb"> 
          <li class="breadcrumb-item"><a href="index.html">
              <svg class="stroke-icon">
                <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-home') }}"></use>
              </svg></a></li>
          <li class="breadcrumb-item">Dashboard</li>
          <li class="breadcrumb-item active">Status</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="container-fluid">
  <div class="row starter-main">
    <div class="col-sm-12">
      <div class="card">
        <div class="card-header pb-0">
          <h4>Welcome, {{ auth()->user()->name }}!</h4>
        </div>
      </div>
    </div>
  </div>
</div>

@endsection

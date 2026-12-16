@extends('layout.app')

@section('title', $title)

@section('content')
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>{{ $title }}</h4>
            </div>
            <div class="page-btn">
                <a href="javascript:history.back()" class="btn" style="background: #1b2850; color: #fff;">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body">
                @if (!empty($content))
                    <div class="legal-policy-content">
                        {!! $content !!}
                    </div>
                @else
                    <p class="text-muted mb-0">No content available yet.</p>
                @endif
            </div>
        </div>
    </div>
@endsection

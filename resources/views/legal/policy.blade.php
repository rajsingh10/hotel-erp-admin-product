@extends('layout.app')

@section('title', $title)

@section('content')
    <style>
        .legal-breadcrumb {
            font-size: 12.5px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .legal-policy-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        }
        .legal-policy-content {
            color: #475569;
            font-size: 14px;
            line-height: 1.65;
        }
        .legal-policy-content h1,
        .legal-policy-content h2,
        .legal-policy-content h3,
        .legal-policy-content h4 {
            color: #0f172a;
            font-weight: 700;
            font-size: 18px;
            margin-bottom: 12px;
        }
        .legal-policy-content > p:first-of-type {
            color: #334155;
            padding-bottom: 10px;
            margin-bottom: 6px;
            border-bottom: 1px solid #f1f5f9;
        }
        .legal-policy-content ol {
            list-style: none;
            padding-left: 0;
            margin: 0 0 10px 0;
            counter-reset: policy-item;
        }
        .legal-policy-content ol > li {
            counter-increment: policy-item;
            position: relative;
            padding: 8px 0 8px 38px;
            border-bottom: 1px solid #f1f5f9;
            color: #475569;
        }
        .legal-policy-content ol > li:last-child {
            border-bottom: none;
        }
        .legal-policy-content ol > li::before {
            content: counter(policy-item);
            position: absolute;
            left: 0;
            top: 8px;
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background: #fff7ed;
            color: #ea580c;
            font-weight: 700;
            font-size: 12.5px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .legal-policy-content ol > li strong {
            color: #0f172a;
            display: block;
            margin-bottom: 2px;
        }
        .legal-policy-content ul {
            padding-left: 20px;
            margin-bottom: 14px;
        }
        .legal-policy-content ul > li {
            padding: 6px 0;
        }
    </style>

    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <div class="legal-breadcrumb">Legal / {{ $title }}</div>
                <h4 style="font-weight: 700; color: #0f172a;">{{ $title }}</h4>
            </div>
            <div class="page-btn">
                <a href="javascript:history.back()" class="btn" style="background: #1b2850; color: #fff; border-radius: 8px;">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <div class="card legal-policy-card">
            <div class="card-body p-4">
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

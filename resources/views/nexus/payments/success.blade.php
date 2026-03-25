@extends('layouts.app')

@section('content')
<div class="success-screen font-orbitron">
    
    <div class="cyber-grid"></div>

    <div class="success-container">
        
        <div class="success-icon-wrapper">
            <div class="success-ping"></div>
            <div class="success-icon-center">
                <svg class="success-svg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
        </div>

        <h1 class="success-title">SUCCESS</h1>
        
        <div class="success-status-bar">
            <span class="status-line"></span>
            <p class="status-text">Transaction_Verified // 200_OK</p>
            <span class="status-line"></span>
        </div>

        <div class="success-message-box">
            <div class="corner-tl"></div>
            <div class="corner-tr"></div>
            <div class="corner-bl"></div>
            <div class="corner-br"></div>
            
            <p class="message-text">
                El protocolo de transferencia ha finalizado. Los recursos han sido asignados a tu terminal de usuario de forma permanente.
            </p>
        </div>

        <div class="system-notification">
            <span class="pulse-dot"></span>
            <p class="notif-text">Se ha enviado un recibo detallado y la factura PDF a tu correo electrónico vinculado.</p>
        </div>

        <div class="success-actions">
            <a href="{{ url('/') }}" class="btn-nexus-main">
                Return_to_Nexus
            </a>
            
            <p class="system-id">
                System_ID: {{ uniqid('NXS_') }} // Secure_Link_Closed
            </p>
        </div>
    </div>
</div>
@endsection

@if(isset($clear_cart) && $clear_cart)
    <script>
        localStorage.removeItem('NEXUS_CART_SESSION');
        console.log("SYSTEM_MSG: Buffer_Cleared_Successfully");
    </script>
@endif
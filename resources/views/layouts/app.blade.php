<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'IA offline v1.0')</title>
    
    <!-- Google Fonts: Inter et Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Inter', 'Poppins', Arial, sans-serif;
            background: linear-gradient(135deg, #002b80 0%, #ffcc00 100%);
            min-height: 100vh;
        }
        .main-container {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(0, 43, 128, 0.10);
            padding: 0;
        }
        .ai-header {
            background: linear-gradient(90deg, #002b80 0%, #ffcc00 100%);
            color: #fff;
            border-radius: 24px 24px 0 0;
            padding: 2rem 1rem;
        }
        .question-input {
            border: 2px solid #e9ecef;
            border-radius: 18px;
            transition: box-shadow 0.3s, border-color 0.3s;
            font-family: inherit;
            background: #f9f9f9;
        }
        .question-input:focus {
            border-color: #002b80;
            box-shadow: 0 0 0 0.2rem rgba(0, 43, 128, 0.10);
            background: #fff;
        }
        .btn-ai {
            background: #ffcc00;
            color: #002b80;
            border: none;
            border-radius: 1rem;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(0,43,128,0.08);
            transition: background 0.3s, color 0.3s, box-shadow 0.3s, transform 0.2s;
        }
        .btn-ai:hover, .btn-ai:focus {
            background: #fff;
            color: #002b80;
            box-shadow: 0 4px 16px rgba(255,204,0,0.18);
            transform: translateY(-2px) scale(1.03);
        }
        .response-container {
            background: #f9f9f9;
            border-radius: 18px;
            border-left: 5px solid #002b80;
        }
        .loading-spinner {
            display: none;
        }
        .stats-card {
            background: #002b80;
            color: #fff;
            border-radius: 18px;
            padding: 1.5rem 1rem;
            box-shadow: 0 2px 8px rgba(0,43,128,0.08);
        }
        .list-group-item-action {
            transition: background 0.3s, color 0.3s;
        }
        .list-group-item-action:hover {
            background: #ffcc00;
            color: #002b80;
        }
        @media (max-width: 767px) {
            .main-container { border-radius: 0; box-shadow: none; }
            .ai-header { border-radius: 0; }
            .stats-card { border-radius: 12px; }
        }
    </style>
    
    @stack('styles')
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="main-container">
                    <!-- Header -->
                    <div class="ai-header p-4 text-center">
                        <h1 class="mb-2" style="font-family: 'Poppins', 'Inter', Arial, sans-serif; font-weight:700; letter-spacing:0.5px;">
                            <i class="fas fa-robot me-3"></i>
                            IA offline v1.0
                        </h1>
                        <p class="mb-0 opacity-75">
                            <i class="fas fa-database me-2"></i>
                            Analyse intelligente des données de production
                        </p>
                    </div>
                    
                    <!-- Content -->
                    <div class="p-4">
                        @yield('content')
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
    </script>
    
    @stack('scripts')
</body>
</html> 
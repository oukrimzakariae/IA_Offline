@extends('layouts.app')

@section('title', 'IA offline v1.0')

@section('content')
<div class="row">
    <!-- Statistiques -->
    <div class="col-md-4 mb-4">
        <div class="stats-card p-3">
            <h5 class="mb-3">
                <i class="fas fa-chart-bar me-2"></i>
                Statistiques
            </h5>
            <div id="stats-content">
                <div class="text-center">
                    <div class="spinner-border spinner-border-sm" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                    <p class="mt-2 mb-0">Chargement des statistiques...</p>
                </div>
            </div>
        </div>
        
        <!-- Historique des questions -->
        <div class="mt-4">
            <h6 class="mb-3">
                <i class="fas fa-history me-2"></i>
                5 dernières questions posées
            </h6>
            <div id="question-history-list"></div>
        </div>
    </div>
    
    <!-- Interface principale -->
    <div class="col-md-8">
        <!-- Formulaire de question -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="card-title mb-3">
                    <i class="fas fa-comments me-2"></i>
                    Posez votre question
                </h5>
                
                <form id="question-form">
                    <div class="mb-3">
                        <textarea 
                            class="form-control question-input" 
                            id="question-input" 
                            rows="3" 
                            placeholder="Ex: Quelle est la production de SAFI_TR1 le 24 février à 15H ?"
                            required
                        ></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="submit" class="btn btn-ai text-blue-dark bg-yellow rounded-xl px-4 py-2 shadow-sm transition-all">
                            <i class="fas fa-paper-plane me-2"></i>
                            Poser la question
                        </button>
                        
                        <div class="loading-spinner">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status">
                                <span class="visually-hidden">Traitement...</span>
                            </div>
                            <span class="text-muted">Traitement en cours...</span>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Zone de réponse -->
        <div id="response-container" class="response-container p-4" style="display: none;">
            <h5 class="mb-3">
                <i class="fas fa-robot me-2"></i>
                Réponse de l'IA
            </h5>
            
            <div id="response-content"></div>
            
            <div class="mt-4 pt-3 border-top">
                <h6 class="text-muted mb-2">
                    <i class="fas fa-code me-2"></i>
                    Requête SQL générée
                </h6>
                <div class="bg-dark text-light p-3 rounded">
                    <code id="sql-query" class="text-info"></code>
                </div>
            </div>
        </div>
        
        <!-- Zone d'erreur -->
        <div id="error-container" class="alert alert-danger" style="display: none;">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <span id="error-message"></span>
        </div>

        {{-- Affichage de la réponse de l'IA sous forme de phrase naturelle --}}
        @if(isset(
            $response))
            <div class="alert alert-info mt-3">
                {{ $response }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Charger les statistiques au démarrage
    loadStats();
    // Charger l'historique au démarrage
    renderQuestionHistory();
    // Gestion du formulaire
    $('#question-form').on('submit', function(e) {
        e.preventDefault();
        askQuestion();
    });
    // Focus automatique sur l'input
    $('#question-input').focus();
    // Ajout des transitions sur les champs
    $('.question-input').addClass('transition-all');
});

function setQuestion(question) {
    $('#question-input').val(question);
    $('#question-input').focus();
}

function loadStats() {
    $.ajax({
        url: '/ai/stats',
        method: 'GET',
        success: function(response) {
            if (response.success) {
                const stats = response.stats;
                let html = `
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="h4 mb-1">${stats.total_records}</div>
                            <small>Enregistrements</small>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="h4 mb-1">${stats.unique_units}</div>
                            <small>Unités</small>
                        </div>
                    </div>
                    <div class="text-center">
                        <small class="opacity-75">
                            Période : ${stats.date_range.min} à ${stats.date_range.max}
                        </small>
                    </div>
                `;
                $('#stats-content').html(html);
            }
        },
        error: function() {
            $('#stats-content').html(`
                <div class="text-center text-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p class="mt-2 mb-0">Erreur de chargement</p>
                </div>
            `);
        }
    });
}

function askQuestion() {
    const question = $('#question-input').val().trim();
    if (!question) {
        showError('Veuillez saisir une question.');
        return;
    }
    // Afficher le loading
    $('.loading-spinner').show();
    $('#response-container').hide();
    $('#error-container').hide();
    $.ajax({
        url: '/ai/ask',
        method: 'POST',
        data: {
            question: question
        },
        success: function(response) {
            $('.loading-spinner').hide();
            if (response.success) {
                showResponse(response.response, response.sql_query);
                saveQuestionToHistory(question);
            } else {
                showError(response.message);
            }
        },
        error: function(xhr) {
            $('.loading-spinner').hide();
            let errorMessage = 'Une erreur est survenue.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            showError(errorMessage);
        }
    });
}

function showResponse(response, sqlQuery) {
    $('#response-content').html(response.replace(/\n/g, '<br>'));
    if (sqlQuery && sqlQuery.trim() !== '') {
        $('#sql-query').text(sqlQuery);
        $('#sql-query').parent().show();
    } else {
        $('#sql-query').text('');
        $('#sql-query').parent().hide();
    }
    $('#response-container').show();
    // Scroll vers la réponse
    $('html, body').animate({
        scrollTop: $('#response-container').offset().top - 100
    }, 500);
}

function showError(message) {
    $('#error-message').text(message);
    $('#error-container').show();
    // Scroll vers l'erreur
    $('html, body').animate({
        scrollTop: $('#error-container').offset().top - 100
    }, 500);
}

// Historique des 5 dernières questions (localStorage)
function saveQuestionToHistory(question) {
    let history = JSON.parse(localStorage.getItem('questionHistory') || '[]');
    // Supprimer si déjà présent
    history = history.filter(q => q !== question);
    // Ajouter en début
    history.unshift(question);
    // Garder les 5 derniers
    history = history.slice(0, 5);
    localStorage.setItem('questionHistory', JSON.stringify(history));
    renderQuestionHistory();
}

function renderQuestionHistory() {
    let history = JSON.parse(localStorage.getItem('questionHistory') || '[]');
    let html = '';
    if (history.length === 0) {
        html = '<div class="text-muted">Aucune question posée récemment.</div>';
    } else {
        html = '<ul class="list-group">';
        history.forEach(q => {
            html += `<li class="list-group-item list-group-item-action" style="cursor:pointer;" onclick="setQuestion('${q.replace(/'/g, "&#39;")}")">${q}</li>`;
        });
        html += '</ul>';
    }
    $('#question-history-list').html(html);
}
</script>
@endpush

@push('styles')
<style>
:root {
    --onee-blue: #003366;
    --onee-blue-light: #e6eef7;
    --onee-blue-medium: #4a7ebB;
    --onee-yellow: #ffd600;
    --onee-grey: #f3f6fa;
}
body {
    background: linear-gradient(120deg, var(--onee-blue-light) 0%, var(--onee-grey) 100%);
    font-family: 'Segoe UI', Arial, sans-serif;
    margin: 0;
    padding: 0;
}
.header-ai {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 32px;
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 2px 12px rgba(0,87,164,0.06);
    padding: 18px 28px 18px 18px;
}
.logo-oncf {
    max-width: 60px;
    height: auto;
}
.header-title h1 {
    margin: 0;
    font-size: 2.1rem;
    font-weight: 700;
    color: var(--oncf-blue);
}
.header-title .subtitle {
    font-size: 1.1rem;
    color: #64748b;
}
.container-ai {
    max-width: 900px;
    margin: 40px auto;
    background: var(--onee-blue-light);
    border-radius: 18px;
    box-shadow: 0 4px 24px rgba(0,51,102,0.08);
    padding: 32px 24px;
    display: flex;
    flex-wrap: wrap;
    gap: 32px;
}
.stats-block {
    flex: 1 1 220px;
    background: #f3f6fa;
    border-radius: 12px;
    padding: 24px 18px;
    box-shadow: 0 2px 8px rgba(0,51,102,0.04);
    margin-bottom: 16px;
    border-left: 6px solid var(--onee-blue);
}
.stats-block h2 {
    font-size: 2.2rem;
    margin: 0 0 8px 0;
    color: var(--onee-blue);
}
.stats-block .stat-label {
    color: #64748b;
    font-size: 1rem;
    margin-bottom: 6px;
}
.stats-block .stat-period {
    font-size: 0.95rem;
    color: #475569;
}
.question-block {
    flex: 2 1 350px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.question-block textarea {
    width: 100%;
    min-height: 60px;
    border-radius: 8px;
    border: 1px solid #b0c4de;
    padding: 10px;
    font-size: 1.1rem;
    resize: vertical;
    background: #e6eef7;
}
.question-block button {
    align-self: flex-end;
    background: var(--onee-yellow);
    color: var(--onee-blue);
    border: none;
    border-radius: 8px;
    padding: 10px 22px;
    font-size: 1.1rem;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(0,51,102,0.08);
    font-weight: bold;
    transition: background 0.2s, color 0.2s;
}
.question-block button:hover {
    background: var(--onee-blue);
    color: #fff;
}
.response-block {
    background: #f3f6fa;
    border-radius: 10px;
    padding: 18px 16px;
    margin-top: 10px;
    box-shadow: 0 1px 4px rgba(0,51,102,0.03);
    color: #22223b;
    border-left: 4px solid var(--onee-yellow);
}
.response-block .sql {
    background: #e6eef7;
    border-radius: 6px;
    padding: 8px 10px;
    font-family: 'Fira Mono', monospace;
    font-size: 0.98rem;
    margin-top: 8px;
    color: var(--onee-blue);
    overflow-x: auto;
}
.history-block {
    margin-top: 24px;
    background: #e6eef7;
    border-radius: 10px;
    padding: 14px 12px;
    box-shadow: 0 1px 4px rgba(0,51,102,0.03);
    border-left: 4px solid var(--onee-yellow);
}
.history-block ul {
    list-style: none;
    padding: 0;
    margin: 0;
}
.history-block li {
    padding: 7px 0;
    border-bottom: 1px solid #dbeafe;
    color: #334155;
}
.history-block li:last-child {
    border-bottom: none;
}
@media (max-width: 900px) {
    .container-ai {
        flex-direction: column;
        padding: 18px 6px;
    }
    .header-ai {
        flex-direction: column;
        gap: 8px;
        text-align: center;
    }
    .header-title h1 {
        font-size: 1.4rem;
    }
}
</style>
@endpush 
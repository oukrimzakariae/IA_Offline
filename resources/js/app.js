import './bootstrap';

$.post('/api/ai/ask', { question: "Ma question" })
  .done(function(response) {
      // Traitement de la réponse
      console.log(response);
  })
  .fail(function(jqXHR, textStatus, errorThrown) {
      // Gestion de l'erreur
      console.error("Erreur API :", textStatus, errorThrown);
  });

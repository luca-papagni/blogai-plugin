jQuery(document).ready(function($) {
    console.log('BlogAI Dashboard JS loaded');
    
    // Variabili globali
    window.ajaxurl = window.ajaxurl || blogaiAjax.ajaxurl;
    window.blogai_nonce = blogaiAjax.nonce;
    
    // Funzione per richiedere articoli extra
    window.requestExtraArticle = function(siteId) {
        console.log('requestExtraArticle called with site_id:', siteId);
        
        if (!confirm(blogaiAjax.messages.confirm_extra_article)) {
            return;
        }
        
        // Trova il pulsante che ha attivato la richiesta
        var button = $('button[data-site-id="' + siteId + '"]');
        if (button.length === 0) {
            button = $('button[onclick*="requestExtraArticle(' + siteId + ')"]');
        }
        
        var originalText = button.text();
        button.text('Richiesta in corso...').prop('disabled', true);
        
                 $.ajax({
             url: ajaxurl,
             type: 'POST',
             data: {
                 action: 'blogai_request_extra_article',
                 nonce: blogai_nonce,
                 site_id: siteId
             },
            success: function(response) {
                console.log('Request extra article response:', response);
                
                if (response.success) {
                    alert(blogaiAjax.messages.success_extra_article);
                    location.reload();
                } else {
                    alert(blogaiAjax.messages.error_extra_article + ' ' + (response.data || ''));
                }
            },
            error: function(xhr, status, error) {
                console.error('Request extra article error:', error);
                alert(blogaiAjax.messages.error_extra_article);
            },
            complete: function() {
                button.text(originalText).prop('disabled', false);
            }
        });
    };
    
    // Funzione per mostrare/nascondere modali
    window.showModal = function() {
        $('#site-modal').fadeIn(300);
        // Mantieni la password corrente nel campo senza obbligare l'utente a reinserirla
        // Il salvataggio lato server aggiornerà la password solo se il campo è valorizzato
    };
    
    window.hideModal = function() {
        $('#site-modal').fadeOut(300);
    };
    
    // Funzione specifica per aggiungere un nuovo sito
    window.showAddSiteModal = function() {
        console.log('showAddSiteModal called');
        populateSiteForm({});
        showModal();
    };
    
    // Funzione per eliminare sito
    window.deleteSite = function(siteId) {
        if (!confirm(blogaiAjax.messages.confirm_delete)) {
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'blogai_delete_site',
                nonce: blogai_nonce,
                site_id: siteId
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Errore durante l\'eliminazione del sito: ' + (response.data || 'Errore sconosciuto'));
                }
            },
            error: function() {
                alert('Errore di connessione durante l\'eliminazione del sito');
            }
        });
    };
    
    // Funzione per configurare sito
    window.configureSite = function(siteId) {
        console.log('configureSite called with siteId:', siteId);
        
        // Se siteId è 0 o null/undefined, è un nuovo sito
        if (!siteId || siteId == 0) {
            console.log('Nuovo sito: apro modal vuoto');
            // Nuovo sito: apri modal vuoto
            populateSiteForm({});
            showModal();
            return;
        }
        
        console.log('Sito esistente: carico i dati per siteId', siteId);
        // Sito esistente: carica i dati
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'blogai_get_site_data',
                nonce: blogai_nonce,
                site_id: siteId
            },
            success: function(response) {
                console.log('Site data response:', response);
                if (response.success) {
                    populateSiteForm(response.data);
                    showModal();
                } else {
                    console.error('Site data error:', response.data);
                    alert('Errore nel caricamento dei dati del sito: ' + (response.data || 'Errore sconosciuto'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', {xhr: xhr, status: status, error: error});
                console.error('Response text:', xhr.responseText);
                alert('Errore di connessione nel caricamento dei dati del sito. Verifica la console per dettagli.');
            }
        });
    };
    
    // Funzione per popolare form sito
    function populateSiteForm(data) {
        console.log('populateSiteForm called with data:', data);
        
        $('#site-id').val(data.id || '');
        $('#site-name').val(data.site_name || '');
        $('#site-url').val(data.site_url || '');
        $('#username').val(data.username || '');
        $('#password').val(''); // Non mostrare password esistente
        $('#categories').val(data.categories || '');
        $('#posting-frequency').val(data.posting_frequency || 'weekly');
        $('#email-review').prop('checked', data.email_review_enabled == 1);
        
        // Campo categoria articoli
        if ($('#article_category').length) {
            console.log('Setting article_category to:', data.category);
            $('#article_category').val(data.category || 'generale');
        } else {
            console.log('Article_category field not found');
        }
        
        // Campi aggiuntivi se esistono - con logging dettagliato
        if ($('#tone').length) {
            console.log('Setting tone to:', data.tone);
            $('#tone').val(data.tone || 'professionale');
        } else {
            console.log('Tone field not found');
        }
        
        if ($('#target-audience').length) {
            console.log('Setting target-audience to:', data.target_audience);
            $('#target-audience').val(data.target_audience || '');
        } else {
            console.log('Target-audience field not found');
        }
        
        if ($('#keywords').length) {
            console.log('Setting keywords to:', data.keywords);
            $('#keywords').val(data.keywords || '');
        } else {
            console.log('Keywords field not found');
        }
        
        if ($('#email-review-enabled').length) {
            console.log('Setting email-review-enabled to:', data.email_review_enabled);
            $('#email-review-enabled').prop('checked', data.email_review_enabled == 1);
        } else {
            console.log('Email-review-enabled field not found');
        }
        
        if ($('#review-email').length) {
            console.log('Setting review-email to:', data.review_email);
            $('#review-email').val(data.review_email || '');
        } else {
            console.log('Review-email field not found');
        }
        
        if ($('#auto-category-enabled').length) {
            console.log('Setting auto-category-enabled to:', data.auto_category_enabled);
            $('#auto-category-enabled').prop('checked', data.auto_category_enabled == 1);
        } else {
            console.log('Auto-category-enabled field not found');
        }
        
        if ($('#category-name').length) {
            console.log('Setting category-name to:', data.category_name);
            $('#category-name').val(data.category_name || '');
        } else {
            console.log('Category-name field not found');
        }
        
        // Nuovi campi: lingua e parole chiave escluse
        if ($('#language').length) {
            console.log('Setting language to:', data.language);
            $('#language').val(data.language || 'it');
        } else {
            console.log('Language field not found');
        }
        
        if ($('#excluded-keywords').length) {
            console.log('Setting excluded-keywords to:', data.excluded_keywords);
            $('#excluded-keywords').val(data.excluded_keywords || '');
        } else {
            console.log('Excluded-keywords field not found');
        }
        
        // Personalizza il titolo del modal
        if (data.id) {
            $('#site-modal h2').text('Modifica Configurazione Sito');
            $('#modal-title').text('Modifica Configurazione Sito');
        } else {
            $('#site-modal h2').text('Configura Nuovo Sito');
            $('#modal-title').text('Configura Nuovo Sito');
        }
        
        // Chiama le funzioni toggle per mostrare/nascondere le sezioni in base ai checkbox
        if (typeof window.toggleEmailReviewSection === 'function') {
            window.toggleEmailReviewSection();
        } else if (typeof toggleEmailReviewSection === 'function') {
            toggleEmailReviewSection();
        } else {
            // Fallback manuale per la sezione email review
            var emailCheckbox = document.getElementById('email-review-enabled');
            var emailSection = document.getElementById('email-review-section');
            if (emailCheckbox && emailSection) {
                emailSection.style.display = emailCheckbox.checked ? 'block' : 'none';
            }
        }
        
        if (typeof window.toggleAutoCategorySection === 'function') {
            window.toggleAutoCategorySection();
        } else if (typeof toggleAutoCategorySection === 'function') {
            toggleAutoCategorySection();
        } else {
            // Fallback manuale per la sezione auto category
            var autoCheckbox = document.getElementById('auto-category-enabled');
            var autoSection = document.getElementById('auto-category-section');
            if (autoCheckbox && autoSection) {
                autoSection.style.display = autoCheckbox.checked ? 'block' : 'none';
            }
        }
        
        console.log('Form populated successfully');
        console.log('Final form values check:');
        console.log('- article_category:', $('#article_category').val());
        console.log('- target-audience:', $('#target-audience').val());
        console.log('- email-review-enabled:', $('#email-review-enabled').prop('checked'));
        console.log('- auto-category-enabled:', $('#auto-category-enabled').prop('checked'));
        console.log('- language:', $('#language').val());
        console.log('- excluded-keywords:', $('#excluded-keywords').val());
    }
    
    // Funzione per salvare configurazione sito - UNICA VERSIONE
    window.saveSiteConfiguration = function() {
        console.log('saveSiteConfiguration called');
        
        var form = $('#site-form');
        if (!form.length) {
            console.error('Form #site-form not found');
            alert('Errore: form non trovato');
            return;
        }
        
        console.log('Form found, creating FormData');
        var formData = new FormData(form[0]);
        
        // Aggiungi action e nonce
        formData.append('action', 'blogai_update_site');
        formData.append('nonce', blogai_nonce);
        
        // Debug: stampa tutti i campi del form
        console.log('FormData contents:');
        for (var pair of formData.entries()) {
            console.log(pair[0] + ': ' + pair[1]);
        }
        
        var button = $('#save-config-btn');
        var originalText = button.text();
        button.text('Salvando...').prop('disabled', true);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                console.log('Save response:', response);
                if (response.success) {
                    alert('Configurazione salvata con successo!');
                    hideModal();
                    location.reload();
                } else {
                    console.error('Save error:', response);
                    alert('Errore nel salvataggio: ' + (response.data || 'Errore sconosciuto'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX save error:', {xhr: xhr, status: status, error: error});
                console.error('Response text:', xhr.responseText);
                alert('Errore di connessione nel salvataggio della configurazione');
            },
            complete: function() {
                button.text(originalText).prop('disabled', false);
            }
        });
    };
    
    // Funzione per submit form sito
    window.submitSiteForm = function(event) {
        console.log('submitSiteForm called');
        event.preventDefault();
        saveSiteConfiguration();
    };
    
    // Funzione per cancellare abbonamento
    window.cancelSubscription = function() {
        if (!confirm('Sei sicuro di voler cancellare l\'abbonamento? Questa azione non è reversibile.')) {
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'blogai_cancel_subscription',
                nonce: blogai_nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('Abbonamento cancellato con successo.');
                    location.reload();
                } else {
                    alert('Errore nella cancellazione dell\'abbonamento: ' + (response.data || 'Errore sconosciuto'));
                }
            },
            error: function() {
                alert('Errore di connessione nella cancellazione dell\'abbonamento');
            }
        });
    };
    
    // Gestione click fuori modal per chiudere
    $(document).on('click', '#site-modal', function(e) {
        if (e.target === this) {
            hideModal();
        }
    });
    
    // Gestione ESC per chiudere modal
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && $('#site-modal').is(':visible')) {
            hideModal();
        }
    });
    
    // Gestione form submit
    $(document).on('submit', '#site-form', function(e) {
        console.log('Form submit event triggered');
        e.preventDefault();
        saveSiteConfiguration();
    });
    
    // Funzione di utilità per debug
    function logDebug(message) {
        if (typeof console !== 'undefined' && console.log) {
            console.log('BlogAI Debug:', message);
        }
    }
    
    console.log('BlogAI Dashboard JS functions loaded');
}); 
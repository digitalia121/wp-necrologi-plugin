/**
 * Editor dell'email di ringraziamento (Impostazioni > Email di ringraziamento).
 * L'anteprima viene generata dal server (stesso codice dell'email vera) a ogni modifica.
 */
jQuery(function ($) {

    const $editor = $('#pfn-email-editor');
    const dati = window.pfnEmailEditor || {};

    if (!$editor.length || !dati.ajax) { return; }

    const ID_MESSAGGIO = 'pfn_email_messaggio';
    const $iframe = $('#pfn-em-iframe');
    const $caricamento = $editor.find('.pfn-em-caricamento');

    /** Ultimo campo di testo usato: li' finiscono i segnaposto (null = messaggio). */
    let ultimo_campo = null;

    /* ---------------------------------------------------------------
     * Lettura della configurazione dai campi
     * ------------------------------------------------------------- */

    let mce = function () {
        return (window.tinymce && tinymce.get(ID_MESSAGGIO) && !tinymce.get(ID_MESSAGGIO).isHidden()) ? tinymce.get(ID_MESSAGGIO) : null;
    };

    let aggiorna_firma = function () {
        let testo = $('#pfn-em-firma').val() || '';
        let div = document.createElement('div');
        let righe = testo.split(/\r?\n/).map(function (r) { div.textContent = r; return div.innerHTML; });
        $('#pfn-em-firma-valore').val(righe.join('<br>'));
    };

    let leggi_config = function () {

        if (mce()) { mce().save(); }
        aggiorna_firma();

        let config = { stile: {} };

        $editor.find('[name^="email_ring["]').each(function () {
            let nome = this.name;
            let m = nome.match(/^email_ring\[([a-z_]+)\](?:\[([a-z_]+)\])?$/);
            if (!m) { return; }
            if ((this.type === 'radio') && !this.checked) { return; }
            let valore = (this.type === 'checkbox') ? (this.checked ? '1' : '') : $(this).val();
            if (m[2]) { config[m[1]] = config[m[1]] || {}; config[m[1]][m[2]] = valore; }
            else { config[m[1]] = valore; }
        });

        return config;
    };

    /* ---------------------------------------------------------------
     * Anteprima
     * ------------------------------------------------------------- */

    let timer = null;
    let richiesta = null;

    let aggiorna_anteprima = function () {

        if (richiesta) { richiesta.abort(); }
        $caricamento.prop('hidden', false);

        richiesta = $.post(dati.ajax, {
            action: dati.anteprima,
            nonce: dati.nonce,
            config: JSON.stringify(leggi_config())
        }).done(function (res) {
            if (!res || !res.success) { return; }
            $iframe.attr('srcdoc', res.data.html);
            $('#pfn-em-oggetto-anteprima').text(res.data.oggetto);
        }).always(function (xhr, stato) {
            if (stato !== 'abort') { $caricamento.prop('hidden', true); }
        });
    };

    let programma_anteprima = function () {
        clearTimeout(timer);
        timer = setTimeout(aggiorna_anteprima, 350);
    };

    $editor.on('input change', 'input, select, textarea', function () {
        if (this.type === 'range') { $(this).closest('.pfn-em-campo').find('output').text(this.value); }
        programma_anteprima();
    });

    // L'editor visuale puo' essere gia' pronto o arrivare dopo.
    let collega_editor = function (ed) {
        if (!ed || ed.id !== ID_MESSAGGIO || ed.pfnCollegato) { return; }
        ed.pfnCollegato = true;
        ed.on('input keyup change undo redo ExecCommand', programma_anteprima);
        ed.on('focus', function () { ultimo_campo = null; });
    };
    $(document).on('tinymce-editor-init', function (e, ed) { collega_editor(ed); });
    if (window.tinymce) { collega_editor(tinymce.get(ID_MESSAGGIO)); }
    $('#' + ID_MESSAGGIO).on('focus', function () { ultimo_campo = null; });

    // Prima anteprima quando la scheda viene aperta (l'iframe nascosto non ha dimensioni).
    let anteprima_iniziale = false;
    let apri_scheda = function () {
        if (anteprima_iniziale) { return; }
        anteprima_iniziale = true;
        aggiorna_anteprima();
    };
    $('.impostazioni-header a[to="email"]').on('click', function () { setTimeout(apri_scheda, 0); });
    if ($editor.closest('content').hasClass('active')) { apri_scheda(); }

    // Computer / telefono
    $editor.on('click', '.pfn-em-dispositivi button', function () {
        $editor.find('.pfn-em-dispositivi button').removeClass('is-attivo');
        $(this).addClass('is-attivo');
        $editor.find('.pfn-em-cornice').attr('data-dispositivo', this.getAttribute('data-dispositivo'));
    });

    /* ---------------------------------------------------------------
     * Modello: carica colori, font e misure predefiniti
     * ------------------------------------------------------------- */

    $editor.on('change', 'input[name="email_ring[modello]"]', function () {
        let stile = (dati.modelli || {})[this.value];
        if (!stile) { return; }
        Object.keys(stile).forEach(function (k) {
            let $campo = $editor.find('[name="email_ring[stile][' + k + ']"]');
            $campo.val(stile[k]);
            if ($campo.attr('type') === 'range') { $campo.closest('.pfn-em-campo').find('output').text(stile[k]); }
        });
    });

    /* ---------------------------------------------------------------
     * Segnaposto: inseriti nell'ultimo campo usato
     * ------------------------------------------------------------- */

    $editor.on('focus', '.pfn-em-testo', function () { ultimo_campo = this; });

    $editor.on('click', '.pfn-em-chip', function () {

        let testo = this.getAttribute('data-segnaposto');

        if (!ultimo_campo && mce()) {
            mce().execCommand('mceInsertContent', false, testo);
            programma_anteprima();
            return;
        }

        let campo = ultimo_campo || document.getElementById(ID_MESSAGGIO);
        if (!campo) { return; }

        let inizio = campo.selectionStart || 0;
        let fine = campo.selectionEnd || inizio;
        campo.value = campo.value.slice(0, inizio) + testo + campo.value.slice(fine);
        campo.focus();
        campo.setSelectionRange(inizio + testo.length, inizio + testo.length);
        $(campo).trigger('input');
    });

    /* ---------------------------------------------------------------
     * Immagine (libreria media di WordPress)
     * ------------------------------------------------------------- */

    let frame = null;

    $('#pfn-em-immagine-scegli').on('click', function (e) {

        e.preventDefault();

        if (!window.wp || !wp.media) { return; }

        if (!frame) {
            frame = wp.media({
                title: 'Immagine dell\'email',
                button: { text: 'Usa questa immagine' },
                library: { type: 'image' },
                multiple: false
            });
            frame.on('select', function () {
                let img = frame.state().get('selection').first().toJSON();
                let anteprima = img.sizes && img.sizes.thumbnail ? img.sizes.thumbnail.url : img.url;
                $('#pfn-em-immagine').val(img.id).trigger('change');
                $('#pfn-em-immagine-anteprima').empty().append($('<img alt="">').attr('src', anteprima));
                $('#pfn-em-immagine-scegli').text('Cambia immagine');
                $('#pfn-em-immagine-rimuovi').prop('hidden', false);
            });
        }

        frame.open();
    });

    $('#pfn-em-immagine-rimuovi').on('click', function () {
        $('#pfn-em-immagine').val('0').trigger('change');
        $('#pfn-em-immagine-anteprima').empty();
        $('#pfn-em-immagine-scegli').text('Carica immagine');
        $(this).prop('hidden', true);
    });

    /* ---------------------------------------------------------------
     * Email di prova
     * ------------------------------------------------------------- */

    $('#pfn-em-prova-invia').on('click', function () {

        let $btn = $(this);
        let $esito = $('#pfn-em-prova-esito');

        $btn.prop('disabled', true);
        $esito.removeClass('is-ok is-err').text('Invio in corso…');

        $.post(dati.ajax, {
            action: dati.prova,
            nonce: dati.nonce,
            config: JSON.stringify(leggi_config()),
            destinatario: $('#pfn-em-prova-email').val()
        }).done(function (res) {
            let msg = res && res.data && res.data.messaggio ? res.data.messaggio : 'Invio non riuscito.';
            $esito.addClass(res && res.success ? 'is-ok' : 'is-err').text(msg);
        }).fail(function () {
            $esito.addClass('is-err').text('Invio non riuscito: errore di comunicazione con il server.');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    // Prima del salvataggio la firma va riportata nel campo nascosto.
    $editor.closest('form').on('submit', aggiorna_firma);

    // Senza invio automatico attivo le impostazioni restano modificabili, ma attenuate.
    let stato_attiva = function () { $editor.toggleClass('is-spenta', !$('#pfn-em-attiva').is(':checked')); };
    $('#pfn-em-attiva').on('change', stato_attiva);
    stato_attiva();
});

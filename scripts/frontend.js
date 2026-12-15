window.DgPlugin = new function () {

    const config = window.portaleFunebreNecrologiData || {};
    const plug_vars = config.vars || {};

    this.site_url = config.siteUrl || '';

    this.get_var = function (vname) { return plug_vars[vname]; };

    /*
     * on_error (facoltativo) viene chiamata se la richiesta fallisce. Se il
     * nonce e' scaduto (pagina servita da una cache di pagina) se ne chiede
     * uno nuovo e si riprova una sola volta.
     */
    this.ajax = function (action_required, callback, data_c, on_error, gia_riprovato) {

        if (!callback) { return; }

        let self = this;

        let dati_call = {
            action: 'portale_funebre_necrologi_ajax',
            dgplugin_action: action_required,
            nonce: config.nonce || ''
        };

        if (data_c) { for (let i in data_c) { dati_call[i] = data_c[i]; } }

        jQuery.ajax({
            type: 'POST',
            url:  config.ajaxUrl || '',
            data: dati_call,
            success: function (response) { if (!response.success) { console.log("NO SUCCESS"); } if (callback) { callback(response.data); } },
            error: function (error) {
                if (error && error.status === 403 && !gia_riprovato && action_required !== 'rinnova_nonce') {
                    self.ajax('rinnova_nonce', function (res) {
                        if (res && res.nonce) { config.nonce = res.nonce; }
                        self.ajax(action_required, callback, data_c, on_error, true);
                    }, null, on_error, true);
                    return;
                }
                console.error('Error:', error);
                if (on_error) { on_error(error); }
            }
        });

    };

};

window.DgNecrologi = new function () {

    let settings = DgPlugin.get_var('necro_settings');

    let get_img_url = function (img_name) { return DgPlugin.get_var('necro_img_url')+img_name; };
    let get_necro_url = function (necro_slug) {
        // Stesso URL canonico generato lato server.
        let modello = DgPlugin.get_var('necrologio_url_modello');
        if (modello) { return modello.replace('%slug%', encodeURIComponent(necro_slug)); }
        return DgPlugin.get_var('necrologio_url')+'/'+necro_slug;
    };

    let singolo = {};

    let raccogli_dati_cordoglio = function ($form) {
        let out = {};
        $form.find('input, select, textarea').each(function () {
            let kname = this.getAttribute('name');
            if (!kname) { return; }
            let type = this.getAttribute('type');
            if (type === 'checkbox' && kname.slice(-2) === '[]') {
                let k = kname.slice(0, -2);
                out[k] = out[k] || [];
                if (this.checked) { out[k].push(this.value); }
                return;
            }
            if (type === 'checkbox') {
                out[kname] = this.checked ? this.value : '';
                return;
            }
            if (type === 'radio') {
                if (this.checked) { out[kname] = this.value; }
                else if (!(kname in out)) { out[kname] = ''; }
                return;
            }
            out[kname] = this.value;
        });
        return out;
    };

    let get_data_decesso_time = function (necro) {
        let data_morte = necro && necro.dati_defunto ? necro.dati_defunto.data_morte : null;
        let time = data_morte ? (new Date(data_morte)).getTime() : NaN;
        return Number.isNaN(time) ? null : time;
    };

    this.ordina_necrologi_lista = function (necrologi) {
        if (!Array.isArray(necrologi) || !settings || !settings.ordine_lista) {
            return necrologi;
        }

        return necrologi.sort(function (a, b) {
            switch (settings.ordine_lista) {
                case 'alfabetico_asc':
                    return (a.nome_defunto || '').localeCompare((b.nome_defunto || ''), 'it', { sensitivity: 'base' });
                case 'alfabetico_desc':
                    return (b.nome_defunto || '').localeCompare((a.nome_defunto || ''), 'it', { sensitivity: 'base' });
                case 'data_decesso_asc':
                case 'data_decesso_desc':
                    let aTime = get_data_decesso_time(a);
                    let bTime = get_data_decesso_time(b);

                    if (aTime === null && bTime === null) { return 0; }
                    if (aTime === null) { return 1; }
                    if (bTime === null) { return -1; }

                    return (settings.ordine_lista === 'data_decesso_desc') ? bTime - aTime : aTime - bTime;
            }

            return 0;
        });
    };

    let scheda_donazioni = function (dati) {

        if (!dati.ente_donazione && !dati.iban_donazione && !dati.codfisc_donazione) { return ''; }
        
        return `<div class="scheda-invito">
            <div class="scheda-invito-head">Donazioni</div>
            <div class="scheda-invito-body"><ul>
                <li><span>Ente benefico:</span>`+dati.ente_donazione+`</li>
                <li><span>Iban:</span>`+dati.iban_donazione+`</li>
                <li><span>Codice fiscale:</span>`+dati.codfisc_donazione+`</li>
            </ul></div>
        </div>`;
    }

    let mostra_dati_cerimonia = function (what, dati_cerimonia, impostazioni) {
        if (!impostazioni) { return ''; }
        let data_cerimonia = '';
        if (dati_cerimonia.data || dati_cerimonia.ora_da) {
            if (settings.mostra_dettagli == '1') { data_cerimonia += ' <span class="titoletto">Data:</span> '; }
            data_cerimonia += '<span class="data-cerimonia">'+(dati_cerimonia.data ? (new Date(dati_cerimonia.data)).toLocaleDateString("it-IT") : '')+'</span> ';
            if (settings.mostra_orari == '1') {
                if (settings.mostra_dettagli == '1') { data_cerimonia += ' - '; }
                data_cerimonia += ' <span class="ora_cerionia">'+(dati_cerimonia.ora_da ? dati_cerimonia.ora_da : '')+'</span>';
            }
            
        }
        let tit = '<h4>'+what+':</h4>';
        let luogo = '';
        if (dati_cerimonia.luogo)  { 
            if (settings.mostra_dettagli == '1') { luogo = ' <span class="titoletto">Luogo:</span> '+luogo; }
            luogo += '<span class="luogo-cerimonia">'+dati_cerimonia.luogo+'</span>';
        }
        switch(impostazioni) {
            case "luogo_data":
                if (!luogo && !data_cerimonia) { return ''; }
                return tit+'<div class="data-e-luogo"><div class="luogo-wrap">'+luogo+'</div> <div class="data-wrap">'+data_cerimonia+'</div></div>';
            case "data_luogo":
                if (!luogo && !data_cerimonia) { return ''; }
                return tit+'<div class="data-e-luogo"><div class="data-wrap">'+data_cerimonia+'</div> <div class="luogo-wrap">'+luogo+'</div></div>';
            case "data":
                if (!data_cerimonia) { return ''; }
                return tit+'<div class="data-e-luogo">'+data_cerimonia+'</div>';
            case "luogo":
                if (!luogo) { return ''; }
                return tit+'<div class="data-e-luogo">'+luogo+'</div>';

        }
    }

    this.crea_necrologio_loop = function (necro) {
        
        let link_div =  document.createElement('a');

        let necroURL = get_necro_url(necro.slug);
        link_div.setAttribute('href',necroURL);

        let mostra_un_bottone = (settings.con_bottone == '1') ? true : false;

        let out = (mostra_un_bottone) ? document.createElement('div') : link_div;
        
        out.classList.add('necrologio-loop');
        
        let thumbnail = get_img_url(necro.thumbnail);

        let defunto   = necro.dati_defunto;
        
        
        let loop_code = '<div class="necro-content"><picture>';
        if (mostra_un_bottone) { loop_code += '<a href="'+necroURL+'">'; }
        loop_code    += ((necro.thumbnail) ? '<img src="'+thumbnail+'"/>' : '');
        if (mostra_un_bottone) { loop_code += '</a>'; }
        loop_code    += '</picture><div class="necro-description">';
        if (mostra_un_bottone) { loop_code += '<a href="'+necroURL+'">'; }
        loop_code    += '<h2>'+necro.nome_defunto+'</h2>';
        if (mostra_un_bottone) { loop_code += '</a>'; }
        
        if (defunto) {
            
            let data_morte   = (defunto.data_morte)  ? (new Date(defunto.data_morte)) : null;
            let data_nascita = (defunto.data_nascita)  ? (new Date(defunto.data_nascita)) : null;

            if (settings.mostra_eta == '1' && data_morte && data_nascita) {

                let anni = data_morte.getFullYear() - data_nascita.getFullYear();

                if (settings.mostra_dettagli) {
                    loop_code += '<div class="eta-defunto"><span class="titolo-eta-defunto">Età:</span> '+anni+' Anni</div>';
                } else {
                    loop_code += '<div class="eta-defunto">'+anni+' Anni</div>';
                }

                if (settings.mostra_decesso == '1' && data_morte) {
                    if (settings.mostra_dettagli) {
                        loop_code += '<div class="data-decesso">Data del decesso: '+data_morte.toLocaleDateString("it-IT")+'</div>';
                    } else {
                        loop_code += '<div class="data-decesso">'+data_morte.toLocaleDateString("it-IT")+'</div>';
                    }
                    
                }
                
            }
        }
        
        loop_code    += mostra_dati_cerimonia('Funerale', necro.funerale, settings.cerimonia); 
        loop_code    += mostra_dati_cerimonia('Rosario', necro.rosario, settings.rosario);
        loop_code    += '</div>';
        if (mostra_un_bottone) {
            loop_code += '<div class="button-wrapper"><a class="button bottone-vai-al-necrologio" href="'+get_necro_url(necro.slug)+'"> Vai al necrologio</a></div>';
        }
        loop_code    += '</div>';
        out.innerHTML = loop_code;

        return out;

    };

    this.crea_necrologio_slide = function (necro) {
        
        let link_div =  document.createElement('a');
        link_div.setAttribute('href',get_necro_url(necro.slug));
        
        let out = link_div;
        
        out.classList.add('necrologio-slide');
        
        let thumbnail = get_img_url(necro.thumbnail);

        let defunto   = necro.dati_defunto;
        
        let loop_code = '<div class="necro-content">';
        loop_code    += '<picture>'+((necro.thumbnail) ? '<img src="'+thumbnail+'"/>' : '')+'</picture>';
        loop_code    += '<div class="necro-description">';
        loop_code    += '<h2>'+necro.nome_defunto+'</h2>';
        
        if (defunto) {
            
            let data_morte   = (defunto.data_morte)  ? (new Date(defunto.data_morte)) : null;
            let data_nascita = (defunto.data_nascita)  ? (new Date(defunto.data_nascita)) : null;

            if (settings.slide_mostra_eta == '1' && data_morte && data_nascita) {

                let anni = data_morte.getFullYear() - data_nascita.getFullYear();

                if (settings.mostra_eta) {
                    loop_code += '<div class="eta-defunto">'+anni+' Anni</div>';
                }
                
            }
            
            if (settings.slide_mostra_decesso == '1' && data_morte) {
                    
                loop_code += '<div class="data-decesso">'+data_morte.toLocaleDateString("it-IT")+'</div>';
                
            }

            if (settings.slide_cerimonia) {
                loop_code    += mostra_dati_cerimonia('Funerale', necro.funerale, settings.cerimonia); 
            }
            if (settings.slide_rosario) {
                loop_code    += mostra_dati_cerimonia('Rosario', necro.rosario, settings.rosario);
            }
            
        }
        
        loop_code    += '</div> </div>';
        out.innerHTML = loop_code;

        return out;

    };

    this.crea_necrologio_singolo = function (necro) {
        
        let necroContent = document.querySelector('.post-necrologio');
        let nomeDefunto  = necroContent.querySelector('.necro-nome-defunto');
        let fotoDefunto  = necroContent.querySelector('picture');
        let testoDefunto = necroContent.querySelector('.necro-testo');
        let mappaWrapper = necroContent.querySelector('.necro-mappa');
        let sezioneDona  = necroContent.querySelector('.sezione-donazioni');

        
        let defunto   = necro.dati_defunto;

        if (settings.defunto_in_hero == "1") {
            nomeDefunto  = necroContent.querySelector('.necro-hero-section .titolo-hero');
        }

        let titolo_cerimonia = (necro && necro.nome_defunto) ? necro.nome_defunto : '';

        if (!titolo_cerimonia) {
            necroContent.innerHTML = '<h1>Non Trovato</h1><p>Questo necrologio non è stato trovato</p>';
            mappaWrapper.innerHTML = '';
        }

        let TESTO_NECROLOGIO = '';
        
        let data_morte   = (defunto.data_morte)   ? (new Date(defunto.data_morte)) : null;
        let data_nascita = (defunto.data_nascita) ? (new Date(defunto.data_nascita)) : null;

        if (settings.eta_su_singolo == '1' && data_morte && data_nascita) { 

            let anni = data_morte.getFullYear() - data_nascita.getFullYear();

            if (settings.mostra_dettagli) {
                TESTO_NECROLOGIO += '<div class="eta-defunto"><span class="titolo-eta-defunto">Età:</span> '+anni+' Anni</div>';
            } else {
                TESTO_NECROLOGIO += '<div class="eta-defunto">'+anni+' Anni</div>';
            }

        }

        DgNecrologi.stato_cordogli(necro);
        DgNecrologi.riempi_donazioni(sezioneDona, necro);

        if (nomeDefunto) {
            nomeDefunto.innerText = titolo_cerimonia;
        }
        

        if (necro.thumbnail) {
            let immagine = get_img_url(necro.thumbnail);
            fotoDefunto.innerHTML = '<a href="'+immagine+'" target="_blank"><img src="'+immagine+'"/></a>';
        }
        if (necro.testo) {
            TESTO_NECROLOGIO += necro.testo;
        }

        testoDefunto.innerHTML = TESTO_NECROLOGIO;

        // Il form puo' mancare se la raccolta dei cordogli e' disattivata.
        let sluggerInput = document.querySelector('.cordo-form-wrapper form input[name="slug"]');
        if (sluggerInput) { sluggerInput.value = necro.slug; }

        return singolo;

    };

    // Quale form di cordoglio aprire, in base ai canali abilitati sul portale.
    this.stato_cordogli = function (necro) {

        let mono      = (necro.cordogli.whatsapp ^ necro.cordogli.email ^ necro.cordogli.pdf) ? true : false;
        let nessuno   = !necro.cordogli.whatsapp && !necro.cordogli.email && !necro.cordogli.pdf;
        let tipo_mono = '';

        if (mono) {
            if (necro.cordogli.email) { tipo_mono = 'email'; }
            if (necro.cordogli.pdf) { tipo_mono = 'pdf'; }
            if (necro.cordogli.whatsapp) { tipo_mono = 'whatsapp'; }
        } else {
            tipo_mono = 'pdf';
            mono      = true;
            nessuno   = false;
        }

        singolo.is_mono              = mono;
        singolo.mono_tipo            = tipo_mono;
        singolo.has_nessun_cordoglio = nessuno;

        return singolo;
    };

    // La scheda donazioni viene sempre inserita dal JavaScript: l'IBAN non e' nell'HTML indicizzabile.
    this.riempi_donazioni = function (sezioneDona, necro) {
        if (!sezioneDona || !settings.mostra_donazioni) { return; }
        let donacode = necro.donazioni ? scheda_donazioni(necro.donazioni) : '';
        // Nascosta e non rimossa: se i dati arrivano con un aggiornamento la scheda ricompare.
        sezioneDona.innerHTML = donacode;
        sezioneDona.style.display = donacode ? '' : 'none';
    };

    /*
     * Verifica dopo il caricamento della pagina: chiede al sito se i
     * necrologi mostrati sono cambiati sul portale e aggiorna la pagina.
     * Parte solo a caricamento completato, per non rallentare la pagina.
     */
    this.dopo_il_caricamento = function (fn) {
        if (document.readyState === 'complete') { setTimeout(fn, 0); return; }
        window.addEventListener('load', function () { setTimeout(fn, 0); });
    };

    // Elementi di lista/slider con l'impronta dei dati, nell'ordine, escluse le copie create da slick.
    let elementi_con_impronta = function ($looper) {
        return $looper.find('[data-pfn-h]').filter(function () {
            return !jQuery(this).closest('.slick-cloned').length;
        });
    };

    /**
     * Lista e slider: aggiunge i necrologi nuovi, sostituisce i modificati,
     * toglie i rimossi e rispetta il nuovo ordine. Con slick attivo lo
     * slider viene ricostruito (solo se qualcosa e' cambiato).
     *
     * @param avvia_slick funzione che inizializza slick sul contenitore (o null)
     */
    this.verifica_lista = function ($looper, tipo, avvia_slick) {

        let noti = elementi_con_impronta($looper).map(function () { return this.getAttribute('data-pfn-h'); }).get();

        DgPlugin.ajax('aggiorna_necrologi', function (res) {

            if (!res || res.stato !== 'aggiornato' || !Array.isArray(res.voci)) { return; }

            let slick    = $looper.hasClass('slick-initialized') && typeof $looper.slick === 'function';
            let corrente = slick ? ($looper.slick('slickCurrentSlide') || 0) : 0;

            if (slick) { $looper.slick('unslick'); }

            let esistenti = {};
            elementi_con_impronta($looper).each(function () { esistenti[this.getAttribute('data-pfn-h')] = this; });

            let frammento = document.createDocumentFragment();
            let numero    = 0;

            res.voci.forEach(function (voce) {
                let el = esistenti[voce.h];
                if (el) {
                    delete esistenti[voce.h];
                } else if (voce.html) {
                    let tmp = document.createElement('div');
                    tmp.innerHTML = voce.html;
                    el = tmp.firstElementChild;
                    if (el) { el.classList.add('pfn-aggiornato'); }
                }
                if (el) { frammento.appendChild(el); numero++; }
            });

            // Rimasti senza corrispondenza: rimossi dal portale o sostituiti dalla versione modificata.
            Object.keys(esistenti).forEach(function (h) { jQuery(esistenti[h]).remove(); });

            $looper.get(0).appendChild(frammento);

            if (slick && avvia_slick) {
                avvia_slick();
                if (numero > 0) { $looper.slick('slickGoTo', Math.min(corrente, numero - 1), true); }
            }

        }, { tipo: tipo, noti: noti.join(',') });
    };


    let validaMail = function (email) {
        return email.match(
            /^(([^<>()[\]\\.,;:\s@\"]+(\.[^<>()[\]\\.,;:\s@\"]+)*)|(\".+\"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/
        );
    };

    let convalida_form = function ($form) {

        let mex = '';

        let testi = {
            required: $form.attr('data-msg-required') || '{campo} è un campo obbligatorio',
            email:    $form.attr('data-msg-email') || 'l\'email inserita è in un formato non valido',
            privacy:  $form.attr('data-msg-privacy') || 'Devi prima accettare la privacy policy!'
        };

        $form.find('.convalidazione').html('<div class="dg_spinner"></div>');

        $form.find('.pfn-cf-field').each(function () {
            if (mex) { return; }

            let $campo    = jQuery(this);
            let tipo      = $campo.attr('data-type');
            let required  = $campo.attr('data-required') === '1';
            let etichetta = $campo.attr('data-label') || '';

            if (tipo === 'heading' || tipo === 'paragraph') { return; }

            let manca = function () {
                mex = ($campo.attr('data-key') === 'privacy') ? testi.privacy : testi.required.replace('{campo}', etichetta);
            };

            if (tipo === 'consent' || tipo === 'radio' || tipo === 'checkboxes') {
                if (required && !$campo.find('input:checked').length) { manca(); }
                return;
            }

            let input = $campo.find('input, select, textarea').get(0);
            if (!input) { return; }

            let valore = String(input.value || '').trim();

            if (!valore) {
                if (required) { manca(); }
                return;
            }

            if (tipo === 'email' && !validaMail(valore)) {
                mex = testi.email;
            } else if (input.checkValidity && !input.checkValidity()) {
                mex = etichetta + ': ' + input.validationMessage;
            }
        });

        let is_valid = !mex;

        if (mex) {
            $form.find('.convalidazione').empty().append(jQuery('<h4 class="messaggio-error"></h4>').text(mex));
        }

        if (is_valid) {
            $form.find('button.invia-a-api').removeClass('disabled');
        } else {
            $form.find('button.invia-a-api').addClass('disabled');
        }

        return is_valid;

    };


    this.invia_cordoglio = function ($form_wrapper) {

        $form = $form_wrapper.find('form');

        if (convalida_form($form)) {

            let dati = raccogli_dati_cordoglio($form);
            
            let esito = function (classe, tag, titolo, testo) {
                let $box = jQuery('<div class="necrologi-loader"></div>');
                $box.append(jQuery('<' + tag + '></' + tag + '>').addClass(classe).text(titolo));
                $box.append(jQuery('<p></p>').text(testo));
                $form.find('.input-content').empty().append($box);
            };

            DgPlugin.ajax('invia_cordoglio_api',function (res) {
                if (res && res.status == 'success') {
                    esito('messaggio-success', 'h2', $form.attr('data-success-title') || 'Invio riuscito', $form.attr('data-success-text') || 'Il tuo cordoglio è stato inviato. Grazie');
                } else if (res && res.validazione) {
                    // Convalida lato server fallita: il form resta compilato.
                    $form.find('.convalidazione').empty().append(jQuery('<h4 class="messaggio-error"></h4>').text(res.validazione));
                } else {
                    esito('messaggio-error', 'h1', $form.attr('data-error-title') || 'Errore', $form.attr('data-error-text') || 'Abbiamo riscontrato un errore. Si prega di riprovare piu tardi');
                }

            },dati, function () {
                esito('messaggio-error', 'h1', $form.attr('data-error-title') || 'Errore', $form.attr('data-error-text') || 'Abbiamo riscontrato un errore. Si prega di riprovare piu tardi');
            });

        }
        
    };
    
};

jQuery(document).ready(function ($) {

    let crea_embed_map = function (indirizzo, zoomL) {
        let econded_ind = encodeURIComponent(indirizzo.replaceAll(',', ''));
        if (!zoomL) { zoomL = 14; }
        let map_url = 'https://maps.google.com/maps?width=100%25&amp;height=450&amp;hl=it&amp;q=' + econded_ind + '&amp;t=&amp;z=' + zoomL + '&amp;ie=UTF8&amp;iwloc=B&amp;output=embed';
        return '<iframe src="' + map_url + '" width="100%" height="450" style="border:0;" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
    };

    $('.lista-necrologi[data-pfn-list]').each(function () {
        let $looper = $(this);
        let $loader = $looper.prev('.necrologi-loader');

        DgNecrologi.slugs = {
            slug_singolo: $looper.data('slug-singolo')
        };

        let avvia_slick = null;

        if ($looper.data('tipo-vis') === 'grid' && $looper.hasClass('slider') && typeof $looper.slick === 'function') {
            avvia_slick = function () {
                $looper.slick({
                    dots: false,
                    infinite: true,
                    speed: 300,
                    slidesToShow: 8,
                    slidesToScroll: 8,
                    responsive: [
                        { breakpoint: 1024, settings: { slidesToShow: 6, slidesToScroll: 6, infinite: true, dots: true } },
                        { breakpoint: 800, settings: { slidesToShow: 4, slidesToScroll: 4, infinite: true, dots: true } },
                        { breakpoint: 600, settings: { slidesToShow: 3, slidesToScroll: 3, infinite: true, dots: true } },
                        { breakpoint: 480, settings: { slidesToShow: 2, slidesToScroll: 2 } },
                        { breakpoint: 380, settings: { slidesToShow: 1, slidesToScroll: 1 } }
                    ]
                });
            };
        }

        // Box gia' generati lato server: a pagina caricata si verifica se sul portale ci sono novita'.
        if ($looper.attr('data-pfn-rendered') === '1') {
            DgNecrologi.dopo_il_caricamento(function () { DgNecrologi.verifica_lista($looper, 'lista', avvia_slick); });
        } else {
            DgPlugin.ajax('get_lista_necrologi', function (cerimonie) {
                cerimonie = DgNecrologi.ordina_necrologi_lista(cerimonie);
                for (let i in cerimonie) {
                    if (cerimonie[i].nome_defunto) {
                        let n_div = DgNecrologi.crea_necrologio_loop(cerimonie[i]);
                        $looper.append(n_div);
                    }
                }
                $loader.css({display: 'none'});
            });
        }

        if (avvia_slick) { avvia_slick(); }
    });

    $('.lista-necrologi[data-pfn-slider]').each(function () {
        let $looper = $(this);
        let $loader = $looper.prev('.necrologi-loader');
        let slideDesktop = parseInt($looper.data('slide-desktop'), 10) || 4;
        let slideTablet = parseInt($looper.data('slide-tablet'), 10) || 3;
        let slideMobile = parseInt($looper.data('slide-mobile'), 10) || 2;

        DgNecrologi.slugs = {
            slug_singolo: $looper.data('slug-singolo')
        };

        let avvia_slick = function () {
            if (typeof $looper.slick == 'function') {
                $looper.slick({
                    dots: false,
                    infinite: true,
                    speed: 300,
                    slidesToShow: Math.ceil(slideDesktop * 1.14),
                    prevArrow: $looper.attr('data-prev-arrow'),
                    nextArrow: $looper.attr('data-next-arrow'),
                    slidesToScroll: 1,
                    responsive: [
                        { breakpoint: 1980, settings: { slidesToShow: slideDesktop } },
                        { breakpoint: 1280, settings: { slidesToShow: slideTablet } },
                        { breakpoint: 768, settings: { slidesToShow: slideMobile } },
                        { breakpoint: 480, settings: { slidesToShow: 1 } }
                    ]
                });
            }
        };

        let avvia_slider = function () {
            $loader.css({display: 'none'});
            avvia_slick();
        };

        // Slide gia' generate lato server: si avvia subito lo slider e, a pagina caricata, si verificano le novita'.
        if ($looper.attr('data-pfn-rendered') === '1') {
            avvia_slider();
            DgNecrologi.dopo_il_caricamento(function () { DgNecrologi.verifica_lista($looper, 'slider', avvia_slick); });
            return;
        }

        DgPlugin.ajax('get_anteprima_necrologi', function (cerimonie) {
            for (let i in cerimonie) {
                if (cerimonie[i].nome_defunto) {
                    let n_div = DgNecrologi.crea_necrologio_slide(cerimonie[i]);
                    $looper.append(n_div);
                }
            }
            avvia_slider();
        });
    });

    $('.post-necrologio[data-pfn-single]').each(function () {
        let $post = $(this);
        let $loader = $('.necrologi-loader');
        let $necroMappa = $post.find('.necro-mappa');
        let slug = $post.data('slug-necrologio');
        let noPopUp = $post.data('no-popup') == 1;

        let mappa_attuale = null;
        let mostra_mappa = function (indirizzo) {
            indirizzo = indirizzo || '';
            if (indirizzo === mappa_attuale) { return; }
            mappa_attuale = indirizzo;
            if (indirizzo) {
                $necroMappa.find('.mappa-cerimonia').html(crea_embed_map(indirizzo, 14));
                $necroMappa.show();
            } else {
                $necroMappa.find('.mappa-cerimonia').empty();
                $necroMappa.hide();
            }
        };

        // prerenderizzato: contenuto gia' generato lato server, qui si attivano solo le parti interattive.
        let attiva_necrologio = function (cerimonia, prerenderizzato) {

            let $formCord = $post.find('.cordo-form-wrapper');
            let dati_necro;

            if (prerenderizzato) {
                dati_necro = DgNecrologi.stato_cordogli(cerimonia);
                DgNecrologi.riempi_donazioni($post.find('.sezione-donazioni').get(0), cerimonia);
            } else {
                let agenzia = 'Onoranze Funebri';

                if (cerimonia.agenzia && cerimonia.agenzia.ragione_sociale) {
                    agenzia = cerimonia.agenzia.ragione_sociale;
                }

                document.title = cerimonia.nome_defunto + ' - ' + agenzia;

                dati_necro = DgNecrologi.crea_necrologio_singolo(cerimonia);
            }

            if (noPopUp) {
                $formCord.attr('active', dati_necro.mono_tipo);
            }

            if (!cerimonia.cordogli.whatsapp) {
                $post.find('button.manda-con-whatsapp').remove();
                $post.find('.button.scrivi-su-whatsapp').remove();
            } else if (cerimonia.contatto_principale.whatsapp) {
                let link_wt = 'https://api.whatsapp.com/send?phone=' + cerimonia.contatto_principale.whatsapp + '&text=';
                $post.find('.button.scrivi-su-whatsapp').attr('href', link_wt);
            }
            if (!cerimonia.cordogli.email) { $post.find('button.manda-con-email').remove(); }
            if (!cerimonia.cordogli.pdf) { $post.find('button.manda-con-pdf').remove(); }

            $loader.fadeOut();

            if (dati_necro.has_nessun_cordoglio) {
                $post.find('.invia-cordoglio').remove();
            }

            mostra_mappa(cerimonia.mappa);

            $post.find('.invia-cordoglio').click(function () {
                if (noPopUp) {
                    $("html, body").animate({ scrollTop: $('#form-di-cordoglio').offset().top - 70 }, 1000);
                    return;
                }
                if (dati_necro.is_mono) {
                    $formCord.attr('active', dati_necro.mono_tipo);
                    return;
                }
                $formCord.attr('active', '');
            });

            $post.find('button.popclose').click(function () {
                $formCord.removeAttr('active');
            });

            $post.find('.form-buttons .manda-con-email').click(function () {
                $formCord.attr('active', 'email');
                $formCord.find('input[name="tipo"]').val('email');
            });
            $post.find('.form-buttons .manda-con-pdf').click(function () {
                $formCord.attr('active', 'pdf');
                $formCord.find('input[name="tipo"]').val('pdf');
            });
            $post.find('.form-buttons .manda-con-whatsapp').click(function () {
                $formCord.attr('active', 'whatsapp');
                $formCord.find('input[name="tipo"]').val('whatsapp');
            });

            $post.find('form .invia-a-api').click(function() {
                DgNecrologi.invia_cordoglio($formCord);
            });

            $post.fadeIn();

            // Link aggiuntivi e condivisione sono gia' nell'HTML generato lato server.
            if (prerenderizzato) { return; }

            const shareUrl = encodeURIComponent($post.data('share-url'));

            if (cerimonia.lista_links && cerimonia.lista_links.length > 0) {
                let $cusLinkSec = $post.find('div.custom-links');
                $cusLinkSec.append('<h5>Altri link</h5>');
                let links = cerimonia.lista_links;
                for (let i in links) {
                    $cusLinkSec.append('<a href="' + links[i].url + '" target="_blank">' + links[i].testo + '</a>');
                }
            }

            $post.find('.social-share .shs-icon-wrapper').each(function () {
                $post.find('.share-on.fb').attr('href', `https://www.facebook.com/sharer/sharer.php?u=${shareUrl}`);
                $post.find('.share-on.wa').attr('href', `https://wa.me/?text=${shareUrl}`);
                $post.find('.share-on.tw').attr('href', `https://x.com/intent/post?text=${shareUrl}`);
            });
        };

        /*
         * Necrologio modificato sul portale dopo che la pagina e' stata
         * generata (o messa in cache): si sostituiscono le parti cambiate,
         * senza toccare il form di cordoglio (che potrebbe essere in compilazione).
         */
        let applica_aggiornamento = function (parti, dati_precedenti) {

            let nome_precedente = $post.find('.necro-nome-defunto').first().text() || $post.find('.necro-hero-section .titolo-hero').first().text();

            $post.find('.necro-nome-defunto').text(parti.nome);
            if ($post.attr('data-nome-in-hero') === '1') {
                $post.find('.necro-hero-section .titolo-hero').text(parti.nome);
            }
            if (nome_precedente && parti.nome && nome_precedente !== parti.nome && document.title.indexOf(nome_precedente) !== -1) {
                document.title = document.title.split(nome_precedente).join(parti.nome);
            }

            $post.find('.necro-testo').html(parti.testo);
            $post.find('.necro-content picture').first().html(parti.foto);
            $post.find('.custom-links').html(parti.links);

            let dati = parti.dati || {};

            DgNecrologi.riempi_donazioni($post.find('.sezione-donazioni').get(0), dati);
            mostra_mappa(dati.mappa);

            let wa = dati.contatto_principale ? dati.contatto_principale.whatsapp : '';
            if (wa && (!dati_precedenti.contatto_principale || dati_precedenti.contatto_principale.whatsapp !== wa)) {
                $post.find('.button.scrivi-su-whatsapp').attr('href', 'https://api.whatsapp.com/send?phone=' + wa + '&text=');
            }
        };

        let verifica_singolo = function (dati) {
            DgPlugin.ajax('aggiorna_necrologio', function (res) {
                if (!res) { return; }
                if (res.stato === 'rimosso') {
                    window.location = $post.data('not-found-url');
                    return;
                }
                if (res.stato === 'aggiornato') {
                    applica_aggiornamento(res, dati);
                }
            }, { slug: slug, h: dati.h || '' });
        };

        let datiPagina = $post.find('script.pfn-necrologio-dati').first();

        if (datiPagina.length) {
            let dati = null;
            try { dati = JSON.parse(datiPagina.text()); } catch (e) { dati = null; }
            if (dati) {
                attiva_necrologio(dati, true);
                // A pagina caricata si verifica se il necrologio e' stato modificato sul portale.
                DgNecrologi.dopo_il_caricamento(function () { verifica_singolo(dati); });
                return;
            }
        }

        DgPlugin.ajax('get_necrologio_singolo', function (cerimonia) {
            if (!cerimonia) {
                window.location = $post.data('not-found-url');
                return;
            }
            attiva_necrologio(cerimonia, false);
        }, { slug: slug });
    });

});

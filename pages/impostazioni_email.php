<?php
/**
 * Scheda "Email di ringraziamento" della pagina Impostazioni.
 * I campi fanno parte del form principale e si salvano con il pulsante SALVA;
 * scripts/email-editor.js aggiorna l'anteprima e invia l'email di prova.
 */

if (!defined('ABSPATH')) { exit; }

$em        = PortaleFunebreNecrologi_EmailRingraziamento::GetConfig($impostazioni);
$em_stile  = $em['stile'];
$em_ultimo = get_option(PortaleFunebreNecrologi_EmailRingraziamento::OPZIONE_ULTIMO);
$em_utente = wp_get_current_user();
$em_img    = $em['immagine'] ? wp_get_attachment_image($em['immagine'], 'thumbnail') : '';

$em_campo = static function ($chiave) { return 'email_ring[' . $chiave . ']'; };
$em_stile_campo = static function ($chiave) { return 'email_ring[stile][' . $chiave . ']'; };
?>

<div class="pfn-em" id="pfn-email-editor">

    <div class="pfn-em-attiva">
        <label class="pfn-em-switch">
            <input type="checkbox" name="<?php echo esc_attr($em_campo('attiva')); ?>" value="1" id="pfn-em-attiva"<?php checked($em['attiva']); ?>>
            <span class="pfn-em-switch-slider" aria-hidden="true"></span>
            <span class="pfn-em-switch-testo">Invia un'email di ringraziamento a chi lascia un cordoglio</span>
        </label>
        <p class="pfn-em-nota">
            L'email parte automaticamente quando il portale conferma la ricezione del cordoglio, solo se chi scrive ha inserito un indirizzo email.
            Viene inviata con la funzione email di WordPress: per una consegna affidabile è consigliato un plugin SMTP.
            <?php if (is_array($em_ultimo) && !empty($em_ultimo['ora'])) { ?>
                <br><strong>Ultimo invio:</strong> <?php echo esc_html(wp_date('j F Y, H:i', $em_ultimo['ora'])); ?> &middot;
                <?php echo $em_ultimo['esito'] === 'ok' ? '<span class="pfn-em-ok">riuscito</span>' : '<span class="pfn-em-err">non riuscito</span>'; ?>
            <?php } ?>
        </p>
    </div>

    <div class="pfn-em-layout">

        <div class="pfn-em-impostazioni">

            <!-- Modello -->
            <section class="pfn-em-sezione">
                <h4>Modello</h4>
                <div class="pfn-em-modelli" role="radiogroup" aria-label="Modello dell'email">
                    <?php foreach (PortaleFunebreNecrologi_EmailRingraziamento::MODELLI as $chiave => $nome) { ?>
                        <label class="pfn-em-modello pfn-em-modello-<?php echo esc_attr($chiave); ?>">
                            <input type="radio" name="<?php echo esc_attr($em_campo('modello')); ?>" value="<?php echo esc_attr($chiave); ?>"<?php checked($em['modello'], $chiave); ?>>
                            <span class="pfn-em-modello-miniatura" aria-hidden="true"><i></i><b></b><b></b><b></b></span>
                            <span class="pfn-em-modello-nome"><?php echo esc_html($nome); ?></span>
                        </label>
                    <?php } ?>
                </div>
                <p class="pfn-em-nota">Scegliendo un modello vengono caricati i suoi colori e font, che puoi poi personalizzare qui sotto.</p>
            </section>

            <!-- Contenuto -->
            <section class="pfn-em-sezione">
                <h4>Contenuto</h4>

                <div class="pfn-em-campo">
                    <label for="pfn-em-oggetto">Oggetto</label>
                    <input type="text" id="pfn-em-oggetto" class="pfn-em-testo" name="<?php echo esc_attr($em_campo('oggetto')); ?>" value="<?php echo esc_attr($em['oggetto']); ?>">
                </div>
                <div class="pfn-em-campo">
                    <label for="pfn-em-titolo">Titolo</label>
                    <input type="text" id="pfn-em-titolo" class="pfn-em-testo" name="<?php echo esc_attr($em_campo('titolo')); ?>" value="<?php echo esc_attr($em['titolo']); ?>">
                </div>
                <div class="pfn-em-campo">
                    <label for="pfn-em-sottotitolo">Sottotitolo</label>
                    <input type="text" id="pfn-em-sottotitolo" class="pfn-em-testo" name="<?php echo esc_attr($em_campo('sottotitolo')); ?>" value="<?php echo esc_attr($em['sottotitolo']); ?>">
                </div>

                <div class="pfn-em-campo">
                    <label for="pfn_email_messaggio">Messaggio</label>
                    <?php
                    wp_editor($em['messaggio'], 'pfn_email_messaggio', [
                        'textarea_name' => $em_campo('messaggio'),
                        'media_buttons' => false,
                        'textarea_rows' => 10,
                        'editor_height' => 220,
                        'quicktags'     => ['buttons' => 'strong,em,link,ul,ol,li,close'],
                        'tinymce'       => [
                            'toolbar1'      => 'formatselect,bold,italic,underline,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,unlink,undo,redo',
                            'toolbar2'      => '',
                            'block_formats' => 'Paragrafo=p;Titoletto=h2;Titoletto piccolo=h3',
                        ],
                    ]);
                    ?>
                    <span class="pfn-em-aiuto">Usa il menu "Paragrafo" per inserire titoletti.</span>
                </div>

                <div class="pfn-em-campo">
                    <label for="pfn-em-firma">Firma</label>
                    <textarea id="pfn-em-firma" class="pfn-em-testo" rows="2" data-a-capo="1"><?php echo esc_textarea(str_replace(['<br>', '<br/>', '<br />'], "\n", $em['firma'])); ?></textarea>
                    <input type="hidden" name="<?php echo esc_attr($em_campo('firma')); ?>" id="pfn-em-firma-valore" value="<?php echo esc_attr($em['firma']); ?>">
                </div>

                <div class="pfn-em-campo pfn-em-riga">
                    <label class="pfn-em-check"><input type="checkbox" name="<?php echo esc_attr($em_campo('pulsante_mostra')); ?>" value="1"<?php checked($em['pulsante_mostra']); ?>> Mostra il pulsante per il necrologio</label>
                    <input type="text" class="pfn-em-testo" aria-label="Testo del pulsante" name="<?php echo esc_attr($em_campo('pulsante_testo')); ?>" value="<?php echo esc_attr($em['pulsante_testo']); ?>">
                </div>

                <div class="pfn-em-campo">
                    <label>Segnaposto <span class="pfn-em-aiuto">(clic per inserirli nel campo selezionato)</span></label>
                    <div class="pfn-em-chips">
                        <?php foreach (PortaleFunebreNecrologi_EmailRingraziamento::SEGNAPOSTO as $segnaposto => $descrizione) { ?>
                            <button type="button" class="pfn-em-chip" data-segnaposto="<?php echo esc_attr($segnaposto); ?>" title="<?php echo esc_attr($descrizione); ?>"><?php echo esc_html($segnaposto); ?></button>
                        <?php } ?>
                    </div>
                </div>
            </section>

            <!-- Immagine -->
            <section class="pfn-em-sezione">
                <h4>Immagine <span class="pfn-em-facoltativo">facoltativa</span></h4>

                <div class="pfn-em-immagine">
                    <input type="hidden" name="<?php echo esc_attr($em_campo('immagine')); ?>" id="pfn-em-immagine" value="<?php echo (int) $em['immagine']; ?>">
                    <span class="pfn-em-immagine-anteprima" id="pfn-em-immagine-anteprima"><?php echo $em_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generato da wp_get_attachment_image(). ?></span>
                    <span>
                        <button type="button" class="button" id="pfn-em-immagine-scegli"><?php echo $em['immagine'] ? 'Cambia immagine' : 'Carica immagine'; ?></button>
                        <button type="button" class="button-link pfn-em-rimuovi" id="pfn-em-immagine-rimuovi"<?php echo $em['immagine'] ? '' : ' hidden'; ?>>Rimuovi</button>
                    </span>
                </div>

                <div class="pfn-em-griglia">
                    <div class="pfn-em-campo">
                        <label for="pfn-em-img-pos">Posizione</label>
                        <select id="pfn-em-img-pos" name="<?php echo esc_attr($em_campo('immagine_posizione')); ?>">
                            <?php foreach (PortaleFunebreNecrologi_EmailRingraziamento::POSIZIONI_IMMAGINE as $chiave => $nome) { ?>
                                <option value="<?php echo esc_attr($chiave); ?>"<?php selected($em['immagine_posizione'], $chiave); ?>><?php echo esc_html($nome); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="pfn-em-campo">
                        <label for="pfn-em-img-w">Larghezza <output for="pfn-em-img-w"><?php echo (int) $em['immagine_larghezza']; ?></output> px</label>
                        <input type="range" id="pfn-em-img-w" min="40" max="600" step="10" name="<?php echo esc_attr($em_campo('immagine_larghezza')); ?>" value="<?php echo (int) $em['immagine_larghezza']; ?>">
                    </div>
                </div>
                <span class="pfn-em-aiuto">Un logo, una foto o un'immagine decorativa. Le immagini devono essere pubbliche: in locale non si vedranno nelle email ricevute.</span>
            </section>

            <!-- Colori -->
            <section class="pfn-em-sezione">
                <h4>Colori e sfondi</h4>
                <div class="pfn-em-colori">
                    <?php foreach (PortaleFunebreNecrologi_EmailRingraziamento::COLORI as $chiave => $nome) { ?>
                        <label class="pfn-em-colore" data-colore="<?php echo esc_attr($chiave); ?>">
                            <input type="color" name="<?php echo esc_attr($em_stile_campo($chiave)); ?>" value="<?php echo esc_attr($em_stile[$chiave]); ?>">
                            <span><?php echo esc_html($nome); ?></span>
                        </label>
                    <?php } ?>
                </div>
            </section>

            <!-- Font -->
            <section class="pfn-em-sezione">
                <h4>Font e titoli</h4>
                <div class="pfn-em-griglia">
                    <?php foreach (['font_titoli' => 'Font dei titoli', 'font_testo' => 'Font del testo'] as $chiave => $nome) { ?>
                        <div class="pfn-em-campo">
                            <label for="pfn-em-<?php echo esc_attr($chiave); ?>"><?php echo esc_html($nome); ?></label>
                            <select id="pfn-em-<?php echo esc_attr($chiave); ?>" name="<?php echo esc_attr($em_stile_campo($chiave)); ?>">
                                <?php foreach (PortaleFunebreNecrologi_EmailRingraziamento::FONT as $f => $font) { ?>
                                    <option value="<?php echo esc_attr($f); ?>" style="font-family:<?php echo esc_attr($font[1]); ?>"<?php selected($em_stile[$chiave], $f); ?>><?php echo esc_html($font[0]); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    <?php } ?>

                    <?php
                    $em_misure = [
                        'dimensione_titolo'      => 'Titolo',
                        'dimensione_sottotitolo' => 'Sottotitolo',
                        'dimensione_titoletti'   => 'Titoletti',
                        'dimensione_testo'       => 'Testo',
                        'angoli'                 => 'Arrotondamento angoli',
                        'larghezza'              => 'Larghezza email',
                    ];
                    foreach ($em_misure as $chiave => $nome) {
                        list($min, $max) = PortaleFunebreNecrologi_EmailRingraziamento::LIMITI[$chiave];
                        ?>
                        <div class="pfn-em-campo">
                            <label for="pfn-em-<?php echo esc_attr($chiave); ?>"><?php echo esc_html($nome); ?> <output for="pfn-em-<?php echo esc_attr($chiave); ?>"><?php echo (int) $em_stile[$chiave]; ?></output> px</label>
                            <input type="range" id="pfn-em-<?php echo esc_attr($chiave); ?>" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>" step="<?php echo $chiave === 'larghezza' ? 10 : 1; ?>" name="<?php echo esc_attr($em_stile_campo($chiave)); ?>" value="<?php echo (int) $em_stile[$chiave]; ?>">
                        </div>
                    <?php } ?>

                    <div class="pfn-em-campo">
                        <label for="pfn-em-allineamento">Allineamento</label>
                        <select id="pfn-em-allineamento" name="<?php echo esc_attr($em_stile_campo('allineamento')); ?>">
                            <?php foreach (PortaleFunebreNecrologi_EmailRingraziamento::ALLINEAMENTI as $chiave => $nome) { ?>
                                <option value="<?php echo esc_attr($chiave); ?>"<?php selected($em_stile['allineamento'], $chiave); ?>><?php echo esc_html($nome); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
            </section>

            <!-- Mittente -->
            <section class="pfn-em-sezione">
                <h4>Mittente</h4>
                <div class="pfn-em-griglia">
                    <div class="pfn-em-campo">
                        <label for="pfn-em-mittente-nome">Nome del mittente</label>
                        <input type="text" id="pfn-em-mittente-nome" name="<?php echo esc_attr($em_campo('mittente_nome')); ?>" value="<?php echo esc_attr($em['mittente_nome']); ?>" placeholder="<?php echo esc_attr(get_bloginfo('name')); ?>">
                    </div>
                    <div class="pfn-em-campo">
                        <label for="pfn-em-mittente-email">Email del mittente</label>
                        <input type="text" inputmode="email" id="pfn-em-mittente-email" name="<?php echo esc_attr($em_campo('mittente_email')); ?>" value="<?php echo esc_attr($em['mittente_email']); ?>" placeholder="Predefinita di WordPress">
                    </div>
                    <div class="pfn-em-campo">
                        <label for="pfn-em-rispondi">Rispondi a</label>
                        <input type="text" inputmode="email" id="pfn-em-rispondi" name="<?php echo esc_attr($em_campo('rispondi_a')); ?>" value="<?php echo esc_attr($em['rispondi_a']); ?>" placeholder="Facoltativo">
                    </div>
                </div>
                <span class="pfn-em-aiuto">Usa un indirizzo del dominio del sito (es. info@<?php echo esc_html(wp_parse_url(home_url(), PHP_URL_HOST)); ?>): indirizzi di altri domini, come Gmail, finiscono spesso nello spam.</span>
            </section>

        </div>

        <!-- Anteprima -->
        <div class="pfn-em-anteprima">
            <div class="pfn-em-anteprima-barra">
                <span class="pfn-em-anteprima-titolo">Anteprima</span>
                <span class="pfn-em-dispositivi">
                    <button type="button" class="is-attivo" data-dispositivo="desktop" title="Computer"><span class="dashicons dashicons-desktop"></span></button>
                    <button type="button" data-dispositivo="mobile" title="Telefono"><span class="dashicons dashicons-smartphone"></span></button>
                </span>
            </div>
            <div class="pfn-em-oggetto-anteprima"><span>Oggetto:</span> <strong id="pfn-em-oggetto-anteprima"></strong></div>
            <div class="pfn-em-cornice" data-dispositivo="desktop">
                <iframe id="pfn-em-iframe" title="Anteprima dell'email" sandbox="allow-same-origin"></iframe>
                <span class="pfn-em-caricamento" hidden><span class="spinner is-active"></span></span>
            </div>
            <p class="pfn-em-aiuto">Anteprima con dati di esempio. Le modifiche valgono dopo aver premuto SALVA.</p>

            <div class="pfn-em-prova">
                <label for="pfn-em-prova-email">Invia un'email di prova</label>
                <div class="pfn-em-prova-riga">
                    <input type="text" inputmode="email" id="pfn-em-prova-email" value="<?php echo esc_attr($em_utente ? $em_utente->user_email : ''); ?>">
                    <button type="button" class="button" id="pfn-em-prova-invia">Invia prova</button>
                </div>
                <p class="pfn-em-prova-esito" id="pfn-em-prova-esito" role="status"></p>
            </div>
        </div>

    </div>
</div>

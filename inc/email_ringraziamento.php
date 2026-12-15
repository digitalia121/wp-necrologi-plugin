<?php

if (!defined('ABSPATH')) { exit; }

/**
 * Email di ringraziamento automatica inviata (con wp_mail) a chi lascia un
 * messaggio di cordoglio, dopo che il portale ha confermato la ricezione.
 *
 * La configurazione vive in $impostazioni['email_ringraziamento'] e si
 * modifica nella pagina Impostazioni, scheda "Email di ringraziamento"
 * (scripts/email-editor.js), con anteprima generata da Render().
 */
class PortaleFunebreNecrologi_EmailRingraziamento {

    /** Azioni ajax dell'editor (solo amministratori). */
    const AZIONE_ANTEPRIMA = 'portale_funebre_necrologi_email_anteprima';
    const AZIONE_PROVA     = 'portale_funebre_necrologi_email_prova';
    const NONCE            = 'portale_funebre_necrologi_email_editor';

    /** Esito dell'ultimo invio, mostrato nell'editor. */
    const OPZIONE_ULTIMO = 'portale_funebre_necrologi_email_ultimo_invio';

    /** Massimo di email di ringraziamento allo stesso indirizzo in 24 ore (contro gli abusi). */
    const MAX_PER_INDIRIZZO = 3;

    const MODELLI = [
        'sobrio'   => 'Sobrio',
        'classico' => 'Classico con intestazione',
        'semplice' => 'Lettera semplice',
    ];

    const POSIZIONI_IMMAGINE = [
        'intestazione'    => 'In alto, nell\'intestazione',
        'sopra_titolo'    => 'Sopra il titolo',
        'sotto_messaggio' => 'Sotto il messaggio',
    ];

    const ALLINEAMENTI = [
        'center' => 'Centrato',
        'left'   => 'A sinistra',
    ];

    /** Font sicuri per le email: nessun font da scaricare, sempre con un ripiego. */
    const FONT = [
        'georgia'   => ['Georgia', "Georgia, 'Times New Roman', Times, serif"],
        'garamond'  => ['Garamond', "Garamond, 'EB Garamond', Georgia, serif"],
        'palatino'  => ['Palatino', "'Palatino Linotype', Palatino, 'Book Antiqua', Georgia, serif"],
        'times'     => ['Times New Roman', "'Times New Roman', Times, serif"],
        'arial'     => ['Arial', 'Arial, Helvetica, sans-serif'],
        'helvetica' => ['Helvetica', "'Helvetica Neue', Helvetica, Arial, sans-serif"],
        'verdana'   => ['Verdana', 'Verdana, Geneva, sans-serif'],
        'trebuchet' => ['Trebuchet MS', "'Trebuchet MS', Tahoma, sans-serif"],
        'tahoma'    => ['Tahoma', 'Tahoma, Verdana, sans-serif'],
    ];

    const COLORI = [
        'colore_sfondo'         => 'Sfondo della pagina',
        'colore_contenuto'      => 'Sfondo del contenuto',
        'colore_intestazione'   => 'Sfondo dell\'intestazione',
        'colore_titolo'         => 'Titolo',
        'colore_sottotitolo'    => 'Sottotitolo',
        'colore_titoletti'      => 'Titoletti nel messaggio',
        'colore_testo'          => 'Testo',
        'colore_accento'        => 'Accento (pulsante, link, linee)',
        'colore_testo_pulsante' => 'Testo del pulsante',
    ];

    const LIMITI = [
        'dimensione_titolo'     => [18, 44],
        'dimensione_sottotitolo'=> [12, 28],
        'dimensione_titoletti'  => [14, 32],
        'dimensione_testo'      => [12, 22],
        'angoli'                => [0, 24],
        'larghezza'             => [480, 720],
        'immagine_larghezza'    => [40, 600],
    ];

    /** Segnaposto utilizzabili in oggetto, titoli, messaggio e firma. */
    const SEGNAPOSTO = [
        '{nome}'            => 'Nome di chi ha scritto',
        '{cognome}'         => 'Cognome di chi ha scritto',
        '{defunto}'         => 'Nome del defunto',
        '{link_necrologio}' => 'Indirizzo del necrologio',
        '{sito}'            => 'Nome del sito',
        '{data}'            => 'Data di oggi',
    ];

    /** Tag consentiti nel messaggio (editor semplice). */
    const TAG_MESSAGGIO = [
        'p'          => ['style' => true],
        'br'         => [],
        'strong'     => [],
        'b'          => [],
        'em'         => [],
        'i'          => [],
        'u'          => [],
        'span'       => ['style' => true],
        'a'          => ['href' => true, 'target' => true, 'rel' => true],
        'ul'         => [],
        'ol'         => [],
        'li'         => ['style' => true],
        'h2'         => ['style' => true],
        'h3'         => ['style' => true],
        'blockquote' => [],
    ];

    /* ------------------------------------------------------------------
     * Configurazione
     * ---------------------------------------------------------------- */

    /** Colori, font e misure di ciascun modello. */
    static function StileModello($modello) {

        $base = [
            'font_titoli'            => 'georgia',
            'font_testo'             => 'georgia',
            'dimensione_titolo'      => 28,
            'dimensione_sottotitolo' => 16,
            'dimensione_titoletti'   => 20,
            'dimensione_testo'       => 16,
            'allineamento'           => 'center',
            'angoli'                 => 8,
            'larghezza'              => 600,
        ];

        switch ($modello) {

            case 'classico':
                return array_merge($base, [
                    'colore_sfondo'         => '#efe9e1',
                    'colore_contenuto'      => '#ffffff',
                    'colore_intestazione'   => '#3d4a3f',
                    'colore_titolo'         => '#ffffff',
                    'colore_sottotitolo'    => '#e6dccf',
                    'colore_titoletti'      => '#3d4a3f',
                    'colore_testo'          => '#3b3b3b',
                    'colore_accento'        => '#8a6d3b',
                    'colore_testo_pulsante' => '#ffffff',
                    'font_testo'            => 'helvetica',
                    'dimensione_testo'      => 15,
                    'angoli'                => 4,
                ]);

            case 'semplice':
                return array_merge($base, [
                    'colore_sfondo'         => '#ffffff',
                    'colore_contenuto'      => '#ffffff',
                    'colore_intestazione'   => '#ffffff',
                    'colore_titolo'         => '#222222',
                    'colore_sottotitolo'    => '#666666',
                    'colore_titoletti'      => '#222222',
                    'colore_testo'          => '#333333',
                    'colore_accento'        => '#555555',
                    'colore_testo_pulsante' => '#ffffff',
                    'font_titoli'           => 'palatino',
                    'font_testo'            => 'palatino',
                    'dimensione_titolo'     => 22,
                    'allineamento'          => 'left',
                    'angoli'                => 0,
                ]);

            default: // sobrio
                return array_merge($base, [
                    'colore_sfondo'         => '#f4f1ec',
                    'colore_contenuto'      => '#ffffff',
                    'colore_intestazione'   => '#ffffff',
                    'colore_titolo'         => '#2b2b2b',
                    'colore_sottotitolo'    => '#7a6f62',
                    'colore_titoletti'      => '#2b2b2b',
                    'colore_testo'          => '#444444',
                    'colore_accento'        => '#9c8565',
                    'colore_testo_pulsante' => '#ffffff',
                ]);
        }
    }

    static function Predefinita() {
        return [
            'attiva'             => false,
            'modello'            => 'sobrio',
            'mittente_nome'      => '',
            'mittente_email'     => '',
            'rispondi_a'         => '',
            'oggetto'            => 'Grazie per il tuo messaggio di cordoglio',
            'titolo'             => 'Grazie, {nome}',
            'sottotitolo'        => 'In ricordo di {defunto}',
            'messaggio'          => '<p>Abbiamo ricevuto il tuo messaggio di cordoglio e lo abbiamo consegnato alla famiglia.</p>'
                                  . '<p>Le tue parole sono un conforto prezioso in questo momento. Grazie per la tua vicinanza.</p>',
            'firma'              => 'Con gratitudine,<br>{sito}',
            'pulsante_mostra'    => true,
            'pulsante_testo'     => 'Visita il necrologio',
            'immagine'           => 0,
            'immagine_posizione' => 'sopra_titolo',
            'immagine_larghezza' => 160,
            'stile'              => self::StileModello('sobrio'),
        ];
    }

    static function GetConfig($impostazioni) {
        $salvata = ($impostazioni && isset($impostazioni['email_ringraziamento'])) ? $impostazioni['email_ringraziamento'] : null;
        return is_array($salvata) ? self::Sanitizza($salvata) : self::Predefinita();
    }

    static function IsAttiva($impostazioni) {
        $config = self::GetConfig($impostazioni);
        return $config['attiva'];
    }

    /** Normalizza la configurazione inviata dall'editor o letta dal database. */
    static function Sanitizza($raw) {

        if (is_string($raw)) { $raw = json_decode($raw, true); }

        $def = self::Predefinita();

        if (!is_array($raw)) { return $def; }

        $out = [];

        $out['attiva']  = !empty($raw['attiva']);
        $out['modello'] = (isset($raw['modello']) && isset(self::MODELLI[$raw['modello']])) ? $raw['modello'] : $def['modello'];

        $out['mittente_nome']  = isset($raw['mittente_nome']) ? self::Riga($raw['mittente_nome'], 100) : '';
        $out['mittente_email'] = isset($raw['mittente_email']) ? (string) sanitize_email($raw['mittente_email']) : '';
        $out['rispondi_a']     = isset($raw['rispondi_a']) ? (string) sanitize_email($raw['rispondi_a']) : '';

        foreach (['oggetto' => 200, 'titolo' => 200, 'sottotitolo' => 200, 'pulsante_testo' => 80] as $k => $max) {
            $out[$k] = isset($raw[$k]) ? self::Riga($raw[$k], $max) : $def[$k];
        }

        $out['messaggio'] = isset($raw['messaggio']) ? self::PulisciHtml($raw['messaggio']) : $def['messaggio'];
        // La firma accetta solo gli a capo.
        $out['firma'] = isset($raw['firma']) ? wp_kses(self::Taglia((string) $raw['firma'], 500), ['br' => []]) : $def['firma'];

        $out['pulsante_mostra'] = !empty($raw['pulsante_mostra']);

        $out['immagine']           = isset($raw['immagine']) ? absint($raw['immagine']) : 0;
        $out['immagine_posizione'] = (isset($raw['immagine_posizione']) && isset(self::POSIZIONI_IMMAGINE[$raw['immagine_posizione']])) ? $raw['immagine_posizione'] : $def['immagine_posizione'];
        $out['immagine_larghezza'] = self::Intervallo(isset($raw['immagine_larghezza']) ? $raw['immagine_larghezza'] : null, 'immagine_larghezza', $def['immagine_larghezza']);

        $stile_def = self::StileModello($out['modello']);
        $stile_raw = (isset($raw['stile']) && is_array($raw['stile'])) ? $raw['stile'] : [];
        $stile     = [];

        foreach (array_keys(self::COLORI) as $k) {
            $colore    = isset($stile_raw[$k]) ? sanitize_hex_color((string) $stile_raw[$k]) : '';
            $stile[$k] = $colore ? $colore : $stile_def[$k];
        }

        foreach (['font_titoli', 'font_testo'] as $k) {
            $stile[$k] = (isset($stile_raw[$k]) && isset(self::FONT[$stile_raw[$k]])) ? $stile_raw[$k] : $stile_def[$k];
        }

        foreach (['dimensione_titolo', 'dimensione_sottotitolo', 'dimensione_titoletti', 'dimensione_testo', 'angoli', 'larghezza'] as $k) {
            $stile[$k] = self::Intervallo(isset($stile_raw[$k]) ? $stile_raw[$k] : null, $k, $stile_def[$k]);
        }

        $stile['allineamento'] = (isset($stile_raw['allineamento']) && isset(self::ALLINEAMENTI[$stile_raw['allineamento']])) ? $stile_raw['allineamento'] : $stile_def['allineamento'];

        $out['stile'] = $stile;

        return $out;
    }

    /* ------------------------------------------------------------------
     * Invio
     * ---------------------------------------------------------------- */

    /**
     * Da chiamare dopo che il portale ha confermato il cordoglio. L'email
     * parte dopo aver risposto al browser, cosi' chi scrive non aspetta il
     * server di posta.
     *
     * @param array $dati Dati inviati al portale (first-name, last-name, email, slug).
     */
    static function DopoCordoglio($impostazioni, array $dati) {

        $config = self::GetConfig($impostazioni);

        if (!$config['attiva']) { return; }

        $email = isset($dati['email']) ? sanitize_email($dati['email']) : '';

        if (!$email || !is_email($email)) { return; }
        if (!self::PrenotaIndirizzo($email)) { return; }

        $valori = self::Valori($dati);

        PortaleFunebreNecrologi_Monitor::Differisci(static function () use ($config, $email, $valori) {
            $esito = self::Invia($config, $email, $valori);
            update_option(self::OPZIONE_ULTIMO, ['ora' => time(), 'esito' => $esito ? 'ok' : 'errore'], false);
        });
    }

    /** Valori dei segnaposto per un cordoglio. */
    static function Valori(array $dati) {

        $slug    = isset($dati['slug']) ? sanitize_title($dati['slug']) : '';
        $defunto = '';
        $link    = home_url('/');

        if ($slug !== '') {
            $link = PortaleFunebreNecrologi_Necrologio::UrlDaSlug($slug);
            $necro = PortaleFunebreNecrologi_Repository::GetSingolo($slug);
            if (is_object($necro)) { $defunto = (new PortaleFunebreNecrologi_Necrologio($necro))->Nome(); }
        }

        return [
            '{nome}'            => isset($dati['first-name']) ? trim((string) $dati['first-name']) : '',
            '{cognome}'         => isset($dati['last-name']) ? trim((string) $dati['last-name']) : '',
            '{defunto}'         => $defunto,
            '{link_necrologio}' => $link,
            '{sito}'            => wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES),
            '{data}'            => wp_date(get_option('date_format') ?: 'j F Y'),
        ];
    }

    /** Valori di esempio per l'anteprima e l'email di prova. */
    static function ValoriEsempio() {

        $lista   = PortaleFunebreNecrologi::IsConfigurato() ? PortaleFunebreNecrologi_Render::Necrologi() : null;
        $esempio = $lista ? $lista[0] : null;

        return [
            '{nome}'            => 'Maria',
            '{cognome}'         => 'Bianchi',
            '{defunto}'         => $esempio ? $esempio->Nome() : 'Mario Rossi',
            '{link_necrologio}' => $esempio ? $esempio->Url() : PortaleFunebreNecrologi_Necrologio::UrlDaSlug('mario-rossi'),
            '{sito}'            => wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES),
            '{data}'            => wp_date(get_option('date_format') ?: 'j F Y'),
        ];
    }

    /** Invia l'email. Restituisce l'esito di wp_mail(). */
    static function Invia(array $config, $destinatario, array $valori) {

        $oggetto = self::Oggetto($config, $valori);
        $html    = self::Render($config, $valori);
        $testo   = self::TestoSemplice($config, $valori);

        $headers = ['Content-Type: text/html; charset=UTF-8'];

        if ($config['mittente_email'] && is_email($config['mittente_email'])) {
            $nome      = $config['mittente_nome'] !== '' ? $config['mittente_nome'] : wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
            $headers[] = 'From: ' . self::NomeIntestazione($nome) . ' <' . $config['mittente_email'] . '>';
        } elseif ($config['mittente_nome'] !== '') {
            $nome = $config['mittente_nome'];
            $filtro_nome = static function () use ($nome) { return $nome; };
        }

        if ($config['rispondi_a'] && is_email($config['rispondi_a'])) {
            $headers[] = 'Reply-To: ' . $config['rispondi_a'];
        }

        // Versione solo testo accanto a quella HTML: migliora la consegna e i client senza HTML.
        $alternativa = static function ($phpmailer) use ($testo) { $phpmailer->AltBody = $testo; };

        add_action('phpmailer_init', $alternativa);
        if (isset($filtro_nome)) { add_filter('wp_mail_from_name', $filtro_nome); }

        $esito = wp_mail($destinatario, $oggetto, $html, $headers);

        remove_action('phpmailer_init', $alternativa);
        if (isset($filtro_nome)) { remove_filter('wp_mail_from_name', $filtro_nome); }

        return (bool) $esito;
    }

    /**
     * Limita le email allo stesso indirizzo: chi conosce un indirizzo non
     * puo' usare il form per inondarlo di ringraziamenti.
     */
    private static function PrenotaIndirizzo($email) {

        $max = (int) apply_filters('portale_funebre_necrologi_email_max_per_indirizzo', self::MAX_PER_INDIRIZZO);

        if ($max <= 0) { return true; }

        $chiave = 'pfn_em_' . md5(strtolower($email));
        $invii  = get_transient($chiave);
        $invii  = is_array($invii) ? array_filter($invii, static function ($t) { return $t > time() - DAY_IN_SECONDS; }) : [];

        if (count($invii) >= $max) { return false; }

        $invii[] = time();
        set_transient($chiave, array_values($invii), DAY_IN_SECONDS);

        return true;
    }

    /* ------------------------------------------------------------------
     * Rendering
     * ---------------------------------------------------------------- */

    static function Oggetto(array $config, array $valori) {
        // Una sola riga: niente a capo nell'intestazione Subject.
        return trim(preg_replace('/[\r\n\t]+/', ' ', wp_strip_all_tags(self::Sostituisci($config['oggetto'], $valori))));
    }

    /** Testo con i segnaposto sostituiti, gia' pronto per l'HTML. */
    private static function TestoHtml($testo, array $valori) {
        return esc_html(self::Sostituisci($testo, $valori));
    }

    private static function Sostituisci($testo, array $valori) {
        return strtr((string) $testo, $valori);
    }

    /** HTML completo dell'email: tabelle e stili in linea, come richiedono i client di posta. */
    static function Render(array $config, array $valori) {

        $s        = $config['stile'];
        $modello  = $config['modello'];
        $allinea  = $s['allineamento'];
        $f_titoli = self::FONT[$s['font_titoli']][1];
        $f_testo  = self::FONT[$s['font_testo']][1];
        $larghezza = (int) $s['larghezza'];
        $raggio   = (int) $s['angoli'];

        $valori_html = array_map('esc_html', $valori);

        $titolo      = self::TestoHtml($config['titolo'], $valori);
        $sottotitolo = self::TestoHtml($config['sottotitolo'], $valori);
        $messaggio   = self::StiliMessaggio(self::Sostituisci($config['messaggio'], $valori_html), $s, $f_titoli);
        $firma       = self::Sostituisci($config['firma'], $valori_html);
        $link        = esc_url($valori['{link_necrologio}']);
        $preheader   = $sottotitolo !== '' ? $sottotitolo : $titolo;

        // Immagine
        $img_html = '';
        $img_url  = $config['immagine'] ? wp_get_attachment_image_url($config['immagine'], 'large') : '';
        if ($img_url) {
            $img_w    = min((int) $config['immagine_larghezza'], $larghezza - 48);
            $margine  = $allinea === 'center' ? '0 auto' : '0';
            $img_html = '<img src="' . esc_url($img_url) . '" width="' . $img_w . '" alt="" style="display:block;width:' . $img_w . 'px;max-width:100%;height:auto;border:0;margin:' . $margine . ';">';
        }
        $img_pos = $config['immagine_posizione'];

        $con_intestazione = ($modello === 'classico');

        ob_start();
        ?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<title><?php echo esc_html(self::Oggetto($config, $valori)); ?></title>
<style>
  body { margin:0; padding:0; }
  a { color: <?php echo esc_html($s['colore_accento']); ?>; }
  @media only screen and (max-width: 620px) {
    .pfn-em-contenitore { width:100% !important; }
    .pfn-em-pad { padding-left:20px !important; padding-right:20px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background-color:<?php echo esc_attr($s['colore_sfondo']); ?>;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;"><?php echo $preheader; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gia' passato da esc_html(). ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:<?php echo esc_attr($s['colore_sfondo']); ?>;">
<tr><td align="center" style="padding:<?php echo $modello === 'semplice' ? '24px 12px' : '32px 12px'; ?>;">

<table role="presentation" class="pfn-em-contenitore" width="<?php echo (int) $larghezza; ?>" cellpadding="0" cellspacing="0" border="0" style="width:<?php echo (int) $larghezza; ?>px;max-width:100%;background-color:<?php echo esc_attr($s['colore_contenuto']); ?>;border-radius:<?php echo (int) $raggio; ?>px;<?php echo $modello === 'sobrio' ? 'border:1px solid ' . esc_attr(self::Schiarisci($s['colore_accento'])) . ';' : ''; ?>">

<?php if ($con_intestazione) { ?>
<tr><td class="pfn-em-pad" align="<?php echo esc_attr($allinea); ?>" style="background-color:<?php echo esc_attr($s['colore_intestazione']); ?>;padding:32px 40px;border-radius:<?php echo (int) $raggio; ?>px <?php echo (int) $raggio; ?>px 0 0;text-align:<?php echo esc_attr($allinea); ?>;">
    <?php if ($img_html && in_array($img_pos, ['intestazione', 'sopra_titolo'], true)) { echo '<div style="margin-bottom:20px;">' . $img_html . '</div>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    <?php if ($titolo !== '') { ?><h1 style="margin:0;font-family:<?php echo esc_attr($f_titoli); ?>;font-size:<?php echo (int) $s['dimensione_titolo']; ?>px;line-height:1.25;font-weight:normal;color:<?php echo esc_attr($s['colore_titolo']); ?>;"><?php echo $titolo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1><?php } ?>
    <?php if ($sottotitolo !== '') { ?><p style="margin:10px 0 0;font-family:<?php echo esc_attr($f_titoli); ?>;font-size:<?php echo (int) $s['dimensione_sottotitolo']; ?>px;line-height:1.4;font-style:italic;color:<?php echo esc_attr($s['colore_sottotitolo']); ?>;"><?php echo $sottotitolo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p><?php } ?>
</td></tr>
<?php } elseif ($img_html && $img_pos === 'intestazione') { ?>
<tr><td class="pfn-em-pad" align="<?php echo esc_attr($allinea); ?>" style="background-color:<?php echo esc_attr($s['colore_intestazione']); ?>;padding:28px 40px 0;border-radius:<?php echo (int) $raggio; ?>px <?php echo (int) $raggio; ?>px 0 0;"><?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
<?php } ?>

<tr><td class="pfn-em-pad" style="padding:<?php echo $modello === 'semplice' ? '8px 24px 32px' : '36px 40px'; ?>;text-align:<?php echo esc_attr($allinea); ?>;font-family:<?php echo esc_attr($f_testo); ?>;font-size:<?php echo (int) $s['dimensione_testo']; ?>px;line-height:1.6;color:<?php echo esc_attr($s['colore_testo']); ?>;">

    <?php if (!$con_intestazione) { ?>
        <?php if ($img_html && $img_pos === 'sopra_titolo') { echo '<div style="margin-bottom:24px;">' . $img_html . '</div>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php if ($titolo !== '') { ?><h1 style="margin:0;font-family:<?php echo esc_attr($f_titoli); ?>;font-size:<?php echo (int) $s['dimensione_titolo']; ?>px;line-height:1.25;font-weight:normal;color:<?php echo esc_attr($s['colore_titolo']); ?>;"><?php echo $titolo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1><?php } ?>
        <?php if ($sottotitolo !== '') { ?><p style="margin:8px 0 0;font-family:<?php echo esc_attr($f_titoli); ?>;font-size:<?php echo (int) $s['dimensione_sottotitolo']; ?>px;line-height:1.4;font-style:italic;color:<?php echo esc_attr($s['colore_sottotitolo']); ?>;"><?php echo $sottotitolo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p><?php } ?>
        <?php if ($modello === 'sobrio' && ($titolo !== '' || $sottotitolo !== '')) { ?>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="<?php echo esc_attr($allinea); ?>" style="margin:22px <?php echo $allinea === 'center' ? 'auto' : '0'; ?> 6px;"><tr><td style="width:48px;height:2px;line-height:2px;font-size:0;background-color:<?php echo esc_attr($s['colore_accento']); ?>;">&nbsp;</td></tr></table>
            <div style="clear:both;height:0;line-height:0;font-size:0;">&nbsp;</div>
        <?php } elseif ($titolo !== '' || $sottotitolo !== '') { ?>
            <div style="height:18px;line-height:18px;font-size:0;">&nbsp;</div>
        <?php } ?>
    <?php } ?>

    <div style="margin-top:<?php echo $con_intestazione ? '0' : '14px'; ?>;"><?php echo $messaggio; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pulito con wp_kses() in Sanitizza(). ?></div>

    <?php if ($img_html && $img_pos === 'sotto_messaggio') { echo '<div style="margin:24px 0 0;">' . $img_html . '</div>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

    <?php if ($config['pulsante_mostra'] && $config['pulsante_testo'] !== '' && $link) { ?>
        <?php if ($modello === 'semplice') { ?>
            <p style="margin:24px 0 0;"><a href="<?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" style="color:<?php echo esc_attr($s['colore_accento']); ?>;text-decoration:underline;"><?php echo self::TestoHtml($config['pulsante_testo'], $valori); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></p>
        <?php } else { ?>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="<?php echo esc_attr($allinea); ?>" style="margin:28px <?php echo $allinea === 'center' ? 'auto' : '0'; ?> 0;">
                <tr><td style="border-radius:<?php echo min(30, (int) $raggio + 2); ?>px;background-color:<?php echo esc_attr($s['colore_accento']); ?>;">
                    <a href="<?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" style="display:inline-block;padding:12px 28px;font-family:<?php echo esc_attr($f_testo); ?>;font-size:15px;line-height:1.2;color:<?php echo esc_attr($s['colore_testo_pulsante']); ?>;text-decoration:none;border-radius:<?php echo min(30, (int) $raggio + 2); ?>px;"><?php echo self::TestoHtml($config['pulsante_testo'], $valori); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                </td></tr>
            </table>
            <div style="clear:both;height:0;line-height:0;font-size:0;">&nbsp;</div>
        <?php } ?>
    <?php } ?>

    <?php if (trim(wp_strip_all_tags($firma)) !== '') { ?>
        <p style="margin:28px 0 0;font-family:<?php echo esc_attr($f_testo); ?>;font-size:<?php echo (int) $s['dimensione_testo']; ?>px;line-height:1.6;color:<?php echo esc_attr($s['colore_testo']); ?>;"><?php echo $firma; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Solo <br>, valori gia' passati da esc_html(). ?></p>
    <?php } ?>

</td></tr>
</table>

</td></tr>
</table>
</body>
</html>
        <?php
        return trim(ob_get_clean());
    }

    /** Versione solo testo dell'email (AltBody). */
    static function TestoSemplice(array $config, array $valori) {

        $parti = [];

        foreach (['titolo', 'sottotitolo'] as $k) {
            $t = trim(self::Sostituisci($config[$k], $valori));
            if ($t !== '') { $parti[] = $t; }
        }

        $messaggio = self::Sostituisci($config['messaggio'], $valori);
        $messaggio = preg_replace('#<br\s*/?>#i', "\n", $messaggio);
        $messaggio = preg_replace('#</(p|h2|h3|li|blockquote)>#i', "\n\n", $messaggio);
        $parti[]   = trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(wp_strip_all_tags($messaggio), ENT_QUOTES, 'UTF-8')));

        if ($config['pulsante_mostra'] && $config['pulsante_testo'] !== '') {
            $parti[] = self::Sostituisci($config['pulsante_testo'], $valori) . ': ' . $valori['{link_necrologio}'];
        }

        $firma = trim(wp_strip_all_tags(preg_replace('#<br\s*/?>#i', "\n", self::Sostituisci($config['firma'], $valori))));
        if ($firma !== '') { $parti[] = $firma; }

        return implode("\n\n", $parti);
    }

    /**
     * Stili in linea per i tag del messaggio (Gmail e Outlook ignorano in parte
     * il blocco <style>). L'allineamento scelto nell'editor resta valido.
     */
    private static function StiliMessaggio($html, array $s, $f_titoli) {

        $stili = [
            'p'          => 'margin:0 0 14px;',
            'h2'         => 'margin:22px 0 10px;font-family:' . $f_titoli . ';font-size:' . (int) $s['dimensione_titoletti'] . 'px;line-height:1.3;font-weight:normal;color:' . $s['colore_titoletti'] . ';',
            'h3'         => 'margin:18px 0 8px;font-family:' . $f_titoli . ';font-size:' . max(12, (int) $s['dimensione_titoletti'] - 4) . 'px;line-height:1.3;font-weight:bold;color:' . $s['colore_titoletti'] . ';',
            'a'          => 'color:' . $s['colore_accento'] . ';text-decoration:underline;',
            'ul'         => 'margin:0 0 14px;padding-left:22px;text-align:left;',
            'ol'         => 'margin:0 0 14px;padding-left:22px;text-align:left;',
            'li'         => 'margin:0 0 6px;',
            'blockquote' => 'margin:0 0 14px;padding:4px 0 4px 16px;border-left:3px solid ' . $s['colore_accento'] . ';font-style:italic;text-align:left;',
        ];

        return preg_replace_callback('#<(p|h2|h3|a|ul|ol|li|blockquote)(\s[^>]*)?>#i', static function ($m) use ($stili) {

            $tag   = strtolower($m[1]);
            $attr  = isset($m[2]) ? $m[2] : '';
            $stile = $stili[$tag];

            if (preg_match('#\sstyle\s*=\s*"([^"]*)"#i', $attr, $s_esistente)) {
                $attr = str_replace($s_esistente[0], ' style="' . esc_attr($stile . $s_esistente[1]) . '"', $attr);
            } else {
                $attr .= ' style="' . esc_attr($stile) . '"';
            }

            return '<' . $tag . $attr . '>';

        }, $html);
    }

    /* ------------------------------------------------------------------
     * Editor (pagina Impostazioni)
     * ---------------------------------------------------------------- */

    static function Init() {
        add_action('wp_ajax_' . self::AZIONE_ANTEPRIMA, [__CLASS__, 'AjaxAnteprima']);
        add_action('wp_ajax_' . self::AZIONE_PROVA, [__CLASS__, 'AjaxProva']);
    }

    /** Configurazione non ancora salvata, inviata dall'editor. */
    private static function ConfigDaRichiesta() {

        check_ajax_referer(self::NONCE, 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['messaggio' => 'Non hai i permessi per questa operazione.'], 403);
        }

        $raw = isset($_POST['config']) ? wp_unslash($_POST['config']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitizzato in Sanitizza().

        return self::Sanitizza(is_string($raw) ? $raw : '');
    }

    static function AjaxAnteprima() {

        $config = self::ConfigDaRichiesta();
        $valori = self::ValoriEsempio();

        wp_send_json_success([
            'html'    => self::Render($config, $valori),
            'oggetto' => self::Oggetto($config, $valori),
        ]);
    }

    static function AjaxProva() {

        $config = self::ConfigDaRichiesta();

        $destinatario = isset($_POST['destinatario']) ? sanitize_email(wp_unslash($_POST['destinatario'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verificato in ConfigDaRichiesta().

        if (!$destinatario || !is_email($destinatario)) {
            wp_send_json_error(['messaggio' => 'Inserisci un indirizzo email valido.']);
        }

        $errore_mail = '';
        $cattura     = static function ($errore) use (&$errore_mail) { $errore_mail = $errore->get_error_message(); };
        add_action('wp_mail_failed', $cattura);

        $esito = self::Invia($config, $destinatario, self::ValoriEsempio());

        remove_action('wp_mail_failed', $cattura);

        if (!$esito) {
            wp_send_json_error(['messaggio' => 'Invio non riuscito' . ($errore_mail ? ': ' . $errore_mail : '.') . ' Controlla la configurazione email del sito (consigliato un plugin SMTP).']);
        }

        wp_send_json_success(['messaggio' => 'Email di prova inviata a ' . $destinatario . '. Controlla anche la cartella spam.']);
    }

    /** Dati per l'editor JavaScript. */
    static function DatiEditor($impostazioni) {

        $modelli = [];
        foreach (array_keys(self::MODELLI) as $m) { $modelli[$m] = self::StileModello($m); }

        return [
            'ajax'     => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce(self::NONCE),
            'anteprima'=> self::AZIONE_ANTEPRIMA,
            'prova'    => self::AZIONE_PROVA,
            'modelli'  => $modelli,
        ];
    }

    /* ------------------------------------------------------------------
     * Utilita'
     * ---------------------------------------------------------------- */

    private static function PulisciHtml($html) {
        $html = wp_kses(self::Taglia((string) $html, 20000), self::TAG_MESSAGGIO);
        // I link del messaggio si aprono in una nuova scheda.
        return preg_replace('#<a\s#i', '<a target="_blank" rel="noopener" ', preg_replace('#\s(target|rel)="[^"]*"#i', '', $html));
    }

    private static function Riga($testo, $max) {
        return self::Taglia(sanitize_text_field((string) $testo), $max);
    }

    private static function Taglia($testo, $max) {
        return function_exists('mb_substr') ? mb_substr($testo, 0, $max) : substr($testo, 0, $max);
    }

    private static function Intervallo($valore, $chiave, $predefinito) {
        if ($valore === null || $valore === '' || !is_numeric($valore)) { return (int) $predefinito; }
        list($min, $max) = self::LIMITI[$chiave];
        return max($min, min($max, (int) $valore));
    }

    /** Nome per l'intestazione From: niente caratteri che rompono l'header. */
    private static function NomeIntestazione($nome) {
        $nome = trim(str_replace(['"', "\r", "\n", '<', '>'], '', (string) $nome));
        return $nome !== '' ? '"' . $nome . '"' : '';
    }

    /** Versione molto chiara di un colore (bordi leggeri del modello "sobrio"). */
    private static function Schiarisci($hex) {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) === 3) { $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2]; }
        if (strlen($hex) !== 6) { return '#e5e5e5'; }
        $out = '#';
        foreach (str_split($hex, 2) as $c) { $out .= str_pad(dechex((int) round(hexdec($c) + (255 - hexdec($c)) * 0.75)), 2, '0', STR_PAD_LEFT); }
        return $out;
    }
}

PortaleFunebreNecrologi_EmailRingraziamento::Init();

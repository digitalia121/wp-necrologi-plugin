<?php 

namespace PortaleFunebreNecrologi;

// Evita l'accesso diretto al file
if (!defined('ABSPATH')) { exit; }

// Classe per gestire la tabella nel database
class DbOpzioniPlugin {

    private $table_name;
    private $legacy_table_names = [];

    // Metodo costruttore della classe
    public function __construct($table_slug, array $legacy_slugs = []) {
        global $wpdb;
        $this->table_name = $wpdb->prefix . str_replace('-','_',$table_slug) . '_opzioni';
        foreach ($legacy_slugs as $legacy_slug) {
            $this->legacy_table_names[] = $wpdb->prefix . str_replace('-','_',$legacy_slug) . '_opzioni';
        }
    }

    public function isPluginInstalled() {
        return (bool) $this->get_active_table_name();
    }

    private function get_active_table_name() {
        global $wpdb;
        $tables = array_merge([$this->table_name], $this->legacy_table_names);
        foreach ($tables as $table_name) {
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) === $table_name) {
                return $table_name;
            }
        }
        return '';
    }

    // Metodo privato per creare la tabella se non esiste
    public function create_table_if_not_exists() {

        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS ".$this->table_name." (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            nome varchar(255) NOT NULL,
            dati longtext NOT NULL,
            creazione datetime NOT NULL,
            modifica datetime NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        \dbDelta($sql);

    }

    // Metodo per inserire una nuova entry nella tabella
    public function insert_entry($nome, $dati) {

        global $wpdb;

        $creazione = current_time('mysql');
        $modifica = $creazione;

        $wpdb->insert(
            $this->table_name,
            [
                'nome'      => $nome,
                'dati'      => json_encode($dati),
                'creazione' => $creazione,
                'modifica'  => $modifica
            ],
            ['%s', '%s', '%s', '%s']
        );

    }

    // Metodo per leggere un'entry dalla tabella per nome
    public function get_entry($nome) {
        global $wpdb;
        if (!$this->isPluginInstalled()) {
            return null;
        }
        $table_name = esc_sql($this->get_active_table_name());
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Internal table name is built from plugin-controlled slugs and escaped above; %i would require WordPress 6.2+.
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . $table_name . ' WHERE nome = %s', $nome), ARRAY_A);
    }

    // Metodo per aggiornare un'entry nella tabella per nome
    public function update_entry($nome, array $dati) {

        global $wpdb;

        $modifica = current_time('mysql');

        $table_name = $this->get_active_table_name() ?: $this->table_name;

        $wpdb->update(
            $table_name,
            [
                'dati'     => json_encode($dati),
                'modifica' => $modifica
            ],
            ['nome' => $nome],
            ['%s', '%s'],
            ['%s']
        );

    }

}

class DbOpzionePlugin implements \ArrayAccess {

    private $DB;

    private $nome,$dati=[],$creazione,$modifica;

    private $ID;

    private $crea_nuovo=false;

    function __construct(DbOpzioniPlugin $dbman, $opt) {
        $this->DB         = $dbman;
        $this->ID         = (isset($opt['id'])) ? $opt['id'] : null;
        $this->nome       = $opt['nome'];
        $this->dati       = json_decode($opt['dati'],true);
        $this->creazione  = $opt['creazione'];
        $this->modifica   = $opt['modifica'];
        $this->crea_nuovo = ($this->ID) ? false : true;
    }

    public function ToArray() { return is_array($this->dati) ? $this->dati : []; }

    // Implementazione di ArrayAccess
    // Niente tipo "mixed" (solo PHP 8): il plugin dichiara compatibilita' con PHP 7.4.
    public function offsetSet($offset, $value): void { $this->dati[$offset] = $value; }

    public function offsetExists($offset): bool { return (isset($this->dati[$offset])) ? true : false; }

    public function offsetUnset($offset): void { unset($this->dati[$offset]); }

    #[\ReturnTypeWillChange]
    public function offsetGet($offset) { return (isset($this->dati[$offset])) ? $this->dati[$offset] : null; }

    function salva() {

        if ($this->crea_nuovo) {
            $this->DB->insert_entry($this->nome, $this->dati);
            $this->crea_nuovo = false;
            return;
        }

        $this->DB->update_entry($this->nome, $this->dati);

    }

}

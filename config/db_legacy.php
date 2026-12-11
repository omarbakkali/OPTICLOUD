<?php
/**
 * config/db_legacy.php — Connexion MySQL de secours (extension « mysql » classique).
 * Utilisée automatiquement quand l'extension PDO MySQL (php_pdo_mysql) n'est pas activée.
 * Offre les seules méthodes dont l'application a besoin : prepare / exec / transactions / lastInsertId.
 * Toutes les valeurs sont échappées avec mysql_real_escape_string() (requêtes « préparées » côté PHP).
 */
class OcDbException extends Exception {}

class OcMysql
{
    private $link;

    public function __construct($host, $user, $pass, $dbname, $charset)
    {
        $this->link = @mysql_connect($host, $user, $pass);
        if (!$this->link) throw new OcDbException('mysql_connect : ' . mysql_error());
        if (!@mysql_select_db($dbname, $this->link)) throw new OcDbException('mysql_select_db(' . $dbname . ') : ' . mysql_error($this->link));
        if (function_exists('mysql_set_charset')) @mysql_set_charset($charset, $this->link);
        $this->exec('SET NAMES ' . $charset);
    }

    public function driver()            { return 'mysql'; }
    public function quote($v)           { return "'" . mysql_real_escape_string((string)$v, $this->link) . "'"; }
    public function prepare($sql)       { return new OcStmt($this, $sql); }
    public function beginTransaction()  { $this->exec('START TRANSACTION'); }
    public function commit()            { $this->exec('COMMIT'); }
    public function rollBack()          { $this->exec('ROLLBACK'); }
    public function lastInsertId()      { return (string)mysql_insert_id($this->link); }
    public function affectedRows()      { return mysql_affected_rows($this->link); }

    /** Exécute du SQL déjà prêt. Retourne la ressource de résultat (SELECT) ou true. */
    public function exec($sql)
    {
        $r = mysql_query($sql, $this->link);
        if ($r === false) throw new OcDbException(mysql_error($this->link), mysql_errno($this->link));
        return $r;
    }
}

class OcStmt
{
    private $db;
    private $sql;
    private $res = null;
    private $affected = 0;

    public function __construct($db, $sql) { $this->db = $db; $this->sql = $sql; }

    /** Remplace chaque « ? » (hors chaînes et identifiants entre guillemets) par la valeur échappée. */
    public function execute($values)
    {
        $out = ''; $n = strlen($this->sql); $k = 0; $q = '';
        for ($i = 0; $i < $n; $i++) {
            $c = $this->sql[$i];
            if ($q !== '') {                                   // à l'intérieur d'une chaîne / d'un identifiant
                $out .= $c;
                if ($c === '\\' && $q !== '`' && $i + 1 < $n) { $out .= $this->sql[++$i]; }
                elseif ($c === $q) {
                    if ($q !== '`' && $i + 1 < $n && $this->sql[$i + 1] === $q) { $out .= $this->sql[++$i]; }   // '' échappé
                    else $q = '';
                }
            } elseif ($c === "'" || $c === '"' || $c === '`') { $q = $c; $out .= $c; }
            elseif ($c === '?') {
                if (!array_key_exists($k, $values)) throw new OcDbException('Paramètre SQL manquant (n°' . ($k + 1) . ')');
                $v = $values[$k++];
                if ($v === null)        $out .= 'NULL';
                elseif (is_int($v))     $out .= (string)$v;
                elseif (is_bool($v))    $out .= $v ? '1' : '0';
                else                    $out .= $this->db->quote($v);
            } else $out .= $c;
        }
        $r = $this->db->exec($out);
        $this->affected = $this->db->affectedRows();
        $this->res = is_resource($r) ? $r : null;
        return true;
    }

    public function fetch()
    {
        if ($this->res === null) return false;
        $row = mysql_fetch_assoc($this->res);
        return $row === false ? false : $row;
    }

    public function fetchAll()
    {
        $rows = array();
        while (($r = $this->fetch()) !== false) $rows[] = $r;
        return $rows;
    }

    public function rowCount() { return $this->affected; }
}

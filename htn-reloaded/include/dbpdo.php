<?php

/**
 * PDO-Verbindung (wird von der Administration benutzt).
 * Zugangsdaten kommen aus config.php (inkl. Umgebungsvariablen).
 */
class Dbpdo {

	private $uid = dbuid; 		#Benutzename
	private $pw = dbPw;			#Password
	private $serv = dbServ;		#Datenbank Server
	private $dbname = dbname;	#Datenbank Name

	private $db_obj = null;  	#Datenbank Objekt PDO
	public $error;				#Fehler Varibale

	public function __construct() {

		$host = $this->serv;
		$db = 'mysql:dbname=' . $this->dbname . ';host=' . $host . ';port=' . dbPort . ';charset=utf8mb4';
		if (getenv('HTN_DB_SOCKET') !== false) $db = 'mysql:dbname=' . $this->dbname . ';unix_socket=' . getenv('HTN_DB_SOCKET') . ';charset=utf8mb4';

		try {
			$this->db_obj = new PDO($db, $this->uid, $this->pw);
			$this->db_obj->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		}
		catch (PDOException $e)
		{
			error_log('HTN PDO: ' . $e->getMessage());
			$this->error = 'Fehler beim Öffnen der Datenbank.';
			die($this->error);
		}
	}// Ende construct

	public function get_db()
	{
		return $this->db_obj;
	}
}

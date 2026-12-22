<?php
/**
 * This file is part of Backup plugin for FacturaScripts
 * Copyright (C) 2021-2026 Carlos Garcia Gomez <carlos@facturascripts.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace FacturaScripts\Plugins\Backup\Controller;

use FacturaScripts\Core\Base\Controller;
use FacturaScripts\Core\Base\ControllerPermissions;
use FacturaScripts\Core\Cache;
use FacturaScripts\Core\DbUpdater;
use FacturaScripts\Core\Response;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\UploadedFile;
use FacturaScripts\Dinamic\Lib\BackupFile;
use FacturaScripts\Dinamic\Lib\BackupSQL;
use FacturaScripts\Dinamic\Model\User;
use PDO;
use Throwable;
use ZipArchive;

/**
 * Backup and restore database and user files of application
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class Backup extends Controller
{
	/** @var string */
	public $active_tab = 'download';

	/** @var array */
	public $backup_list = [];

	/** @var string */
	public $cron_frequency = '';

	/** @var int */
	public $cron_hour = 3;

	/** @var int */
	public $cron_max_backups = 0;

	/** @var int */
	public $cron_monthly_day = 1;

	/** @var int */
	public $cron_weekly_day = 1;

	/** @var string */
	public $current_charset = '';

	/**
	 * Return the max file size that can be uploaded.
	 *
	 * @return float
	 */
	public function getMaxFileUpload()
	{
		return UploadedFile::getMaxFilesize() / 1024 / 1024;
	}

	public function getPageData(): array
	{
		$data = parent::getPageData();
		$data['menu'] = 'admin';
		$data['title'] = 'backup';
		$data['icon'] = 'fa-solid fa-download';
		return $data;
	}

	/**
	 * Runs the controller's private logic.
	 *
	 * @param Response $response
	 * @param User $user
	 * @param ControllerPermissions $permissions
	 */
	public function privateCore(&$response, $user, $permissions)
	{
		parent::privateCore($response, $user, $permissions);

		$this->active_tab = $this->request->inputOrQuery('active_tab', 'download');
		$this->current_charset = Tools::config('mysql_charset', 'utf8');

		// cargamos la configuración del cron
		$this->cron_frequency = Tools::settings('backup', 'frequency', '1 week');
		$this->cron_hour = Tools::settings('backup', 'hour', 3);
		$this->cron_max_backups = (int) Tools::settings('backup', 'max_backups', 0);
		$this->cron_weekly_day = Tools::settings('backup', 'weekly_day', 1);
		$this->cron_monthly_day = Tools::settings('backup', 'monthly_day', 1);

		$action = $this->request->inputOrQuery('action', '');
		switch ($action) {
			case 'create-sql-file':
				$this->createSqlAction();
				break;

			case 'create-zip-file':
				$this->createZipAction();
				break;

			case 'delete-backup':
				$this->deleteBackupAction();
				break;

			case 'download-sql-file':
				$this->downloadSqlAction();
				break;

			case 'download-zip-file':
				$this->downloadZipAction();
				break;

			case 'restore-backup':
				$this->restoreBackupAction();
				break;

			case 'restore-files':
				$this->restoreFilesAction();
				break;

			case 'switch-db-charset':
				$this->switchDbCharsetAction();
				break;

			default:
				break;
		}

		$this->loadBackupFiles();
	}

	private function checkDbBackupCharset(string $filePath): bool
	{
		// abrimos el archivo
		$file = fopen($filePath, 'r');
		if (false === $file) {
			return false;
		}

		// leemos las primeras 1000 líneas y recopilamos todos los charsets encontrados
		$line = 0;
		$foundCharsets = [];
		while ($line < 1000) {
			$line++;
			$buffer = fgets($file);
			if (false === $buffer) {
				break;
			}

			// con límite de palabra: 'CHARSET=utf8mb4;' o a final de línea también cuentan
			if (preg_match_all('/\bCHARSET=(utf8mb4|utf8mb3|utf8)\b/', $buffer, $matches)) {
				foreach ($matches[1] as $charset) {
					// utf8mb3 es lo mismo que utf8
					$normalizedCharset = $charset === 'utf8mb3' ? 'utf8' : $charset;
					$foundCharsets[$normalizedCharset] = true;
				}
			}
		}
		fclose($file);

		// si no encontramos ningún charset, asumimos que es compatible
		if (empty($foundCharsets)) {
			return true;
		}

		// convertimos el array a lista de charsets únicos
		$uniqueCharsets = array_keys($foundCharsets);

		// comparamos con el charset del config.php
		$configCharset = Tools::config('mysql_charset', 'utf8');

		// si hay múltiples charsets mezclados, mostramos un aviso
		if (count($uniqueCharsets) > 1) {
			Tools::log()->warning('backup-charset-mixed-warning', [
				'%charsets%' => implode(', ', $uniqueCharsets),
				'%config-charset%' => $configCharset
			]);
			Tools::log()->info('backup-use-fixer-plugin');
		}

		// verificamos si el charset configurado está entre los encontrados
		if (in_array($configCharset, $uniqueCharsets)) {
			return true;
		}

		// si solo hay un charset y no coincide, mostramos error
		Tools::log()->error('backup-charset-error', [
			'%db-charset%' => implode(', ', $uniqueCharsets),
			'%config-charset%' => $configCharset
		]);
		return false;
	}

	/**
	 * Copia un archivo o carpeta sin sobrescribir nada. En las carpetas que ya existen añade solo lo que falta.
	 *
	 * @param string $src Ruta de origen.
	 * @param string $dest Ruta de destino.
	 */
	private function copyMissing(string $src, string $dest): void
	{
		if (is_file($src)) {
			if (false === file_exists($dest)) {
				copy($src, $dest);
			}
			return;
		}

		// si en el destino hay un archivo con el nombre de la carpeta, lo respetamos
		if (false === is_dir($src) || is_file($dest) || false === Tools::folderCheckOrCreate($dest)) {
			return;
		}

		foreach (Tools::folderScan($src) as $file) {
			$this->copyMissing($src . DIRECTORY_SEPARATOR . $file, $dest . DIRECTORY_SEPARATOR . $file);
		}
	}

	private function createAdminUserAfterRestore(string $nick, string $password): void
	{
		$user = new User();
		$user->nick = $nick;
		$user->admin = true;
		$user->enabled = true;

		if (false === $user->setPassword($password)) {
			Tools::log()->error('restore-admin-password-weak');
			return;
		}

		if (false === $user->save()) {
			Tools::log()->error('record-save-error');
			return;
		}

		Tools::log()->notice('restore-admin-user-created', ['%nick%' => $nick]);
	}

	protected function createSqlAction(): void
	{
		if ($this->permissions->allowExport === false) {
			Tools::log()->error('not-allowed-export');
			return;
		} elseif (false === $this->validateFormToken()) {
			return;
		}

		if (BackupSQL::generate()) {
			Tools::log()->notice('file-ready-to-download');
			return;
		}

		Tools::log()->error('record-save-error');
	}

	protected function createZipAction(): void
	{
		if ($this->permissions->allowExport === false) {
			Tools::log()->error('not-allowed-export');
			return;
		} elseif (false === $this->validateFormToken()) {
			return;
		}

		if (BackupFile::generate()) {
			Tools::log()->notice('file-ready-to-download');
			return;
		}

		Tools::log()->error('record-save-error');
	}

	private function deleteBackupAction(): void
	{
		if ($this->permissions->allowDelete === false) {
			Tools::log()->error('not-allowed-delete');
			return;
		} elseif (false === $this->validateFormToken()) {
			return;
		}

		$db_file = $this->request->input('db_file', '');
		$zip_file = $this->request->input('zip_file', '');
		if (empty($db_file) && empty($zip_file)) {
			Tools::log()->warning('no-file-received');
			return;
		}

		if ($db_file) {
			$db_file_path = $this->getBackupFilePath($db_file, ['sql']);
			if (empty($db_file_path) || false === file_exists($db_file_path)) {
				Tools::log()->error('file-not-found', ['%fileName%' => $db_file]);
				return;
			}

			unlink($db_file_path);
		}

		if ($zip_file) {
			$zip_file_path = $this->getBackupFilePath($zip_file, ['zip']);
			if (empty($zip_file_path) || false === file_exists($zip_file_path)) {
				Tools::log()->error('file-not-found', ['%fileName%' => $zip_file]);
				return;
			}

			unlink($zip_file_path);
		}

		Tools::log()->notice('record-deleted-correctly');
	}

	private function downloadSqlAction(): void
	{
		if ($this->permissions->allowExport === false) {
			Tools::log()->error('not-allowed-export');
			return;
		} elseif (false === $this->validateFormToken()) {
			return;
		}

		$file_name = $this->request->query('file_name', '');
		if (empty($file_name)) {
			Tools::log()->warning('no-file-received');
			return;
		}

		$file_path = $this->getBackupFilePath($file_name, ['sql']);
		if (empty($file_path) || false === file_exists($file_path)) {
			Tools::log()->error('file-not-found', ['%fileName%' => $file_name]);
			return;
		}

		$this->setTemplate(false);
		$this->response->file($file_path, Tools::config('db_name') . '_' . $file_name, 'attachment');
	}

	private function downloadZipAction(): void
	{
		if ($this->permissions->allowExport === false) {
			Tools::log()->error('not-allowed-export');
			return;
		} elseif (false === $this->validateFormToken()) {
			return;
		}

		$file_name = $this->request->query('file_name', '');
		if (empty($file_name)) {
			Tools::log()->warning('no-file-received');
			return;
		}

		$file_path = $this->getBackupFilePath($file_name, ['zip']);
		if (empty($file_path) || false === file_exists($file_path)) {
			Tools::log()->error('file-not-found', ['%fileName%' => $file_name]);
			return;
		}

		$this->setTemplate(false);
		$this->response->file($file_path, Tools::config('db_name') . '_' . $file_name, 'attachment');
	}

	/**
	 * Devuelve la ruta del archivo dentro de MyFiles/Backups, o cadena vacía si el nombre
	 * no es un nombre de archivo simple con extensión permitida (evita path traversal).
	 */
	private function getBackupFilePath(string $fileName, array $extensions): string
	{
		if (strpos($fileName, '/') !== false || strpos($fileName, '\\') !== false || strpos($fileName, '..') !== false) {
			return '';
		}

		$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
		if (false === in_array($extension, $extensions, true)) {
			return '';
		}

		return Tools::folder('MyFiles', 'Backups', $fileName);
	}

	private function getMemoryLimitMb(): int
	{
		$memoryLimit = ini_get('memory_limit');
		if ($memoryLimit === '-1') {
			return -1;
		}

		switch (substr($memoryLimit, -1)) {
			case 'G':
				return substr($memoryLimit, 0, -1) * 1024;

			case 'M':
				return substr($memoryLimit, 0, -1);

			case 'K':
				return round(substr($memoryLimit, 0, -1) / 1024, 2);

			default:
				return (int)$memoryLimit;
		}
	}

	/**
	 * Carga en backup_list las copias de MyFiles/Backups agrupadas por día y fecha.
	 * Ignora los archivos con nombre no válido y los que no se pueden leer o han desaparecido.
	 */
	protected function loadBackupFiles(): void
	{
		// buscamos todos los archivos de la carpeta MyFiles/Backups
		$folder = Tools::folder('MyFiles', 'Backups');
		if (false === Tools::folderCheckOrCreate($folder)) {
			Tools::log()->error('backup-folder-create-error');
			return;
		}

		$grouped = [];

		foreach (Tools::folderScan($folder) as $file) {
			$fileData = $this->parseBackupFileName($file);
			if (empty($fileData)) {
				continue;
			}

			// leemos el tamaño sin avisos: el archivo puede haberse borrado (por ejemplo, por el cron)
			// o no ser accesible entre el escaneo y la lectura, lo que lanzaba «stat failed» (errorcode 5431)
			$filePath = Tools::folder('MyFiles', 'Backups', $file);
			$fileSize = is_file($filePath) ? @filesize($filePath) : false;
			if (false === $fileSize) {
				continue;
			}

			$dayKey = $fileData['day'];
			$fileKey = $fileData['key'];

			if (!isset($grouped[$dayKey])) {
				$grouped[$dayKey] = [];
			}

			if (!isset($grouped[$dayKey][$fileKey])) {
				$grouped[$dayKey][$fileKey] = [
					'datetime' => $fileKey,
					'sql_file' => '',
					'sql_size' => 0,
					'zip_file' => '',
					'zip_size' => 0,
				];
			}

			if ($fileData['extension'] === 'sql') {
				$grouped[$dayKey][$fileKey]['sql_file'] = $file;
				$grouped[$dayKey][$fileKey]['sql_size'] = $fileSize;
			} else {
				$grouped[$dayKey][$fileKey]['zip_file'] = $file;
				$grouped[$dayKey][$fileKey]['zip_size'] = $fileSize;
			}
		}

		// ordenamos los días de más reciente a más antiguo
		krsort($grouped);

		// ordenamos las entradas de cada día de más reciente a más antigua y re-indexamos
		foreach ($grouped as $day => $entries) {
			krsort($entries);
			$grouped[$day] = array_values($entries);
		}

		$this->backup_list = $grouped;
	}

	/**
	 * Copia a Plugins y MyFiles el contenido extraído de una copia de archivos, sin sobrescribir nada.
	 *
	 * @param string $folder Carpeta temporal con el zip extraído.
	 */
	private function moveFiles(string $folder): void
	{
		// los plugins que ya existen se saltan enteros, para no mezclar archivos de versiones distintas
		if (is_dir(Tools::folder($folder, 'Plugins'))) {
			$existing = [];
			foreach (Tools::folderScan(Tools::folder($folder, 'Plugins')) as $file) {
				$src = Tools::folder($folder, 'Plugins', $file);
				$dest = Tools::folder('Plugins', $file);
				if (is_dir($src) && file_exists($dest)) {
					$existing[] = $file;
					continue;
				}

				$this->copyMissing($src, $dest);
			}

			if (!empty($existing)) {
				Tools::log()->warning('restore-files-existing-plugins', ['%plugins%' => implode(', ', $existing)]);
			}
		}

		// si no existe la carpeta MyFiles en el zip, copiamos todo su contenido a la carpeta MyFiles
		$myFiles = Tools::folder($folder, 'MyFiles');
		$source = is_dir($myFiles) ? $myFiles : Tools::folder($folder);
		foreach (Tools::folderScan($source) as $file) {
			// la caché y los temporales de otra instalación no se mezclan con los de esta
			if (in_array($file, ['Cache', 'Tmp'], true)) {
				continue;
			}

			$this->copyMissing($source . DIRECTORY_SEPARATOR . $file, Tools::folder('MyFiles', $file));
		}
	}

	private function parseBackupFileName(string $file): array
	{
		$matches = [];
		$pattern = '/^(\d{4})-(\d{2})-(\d{2})_(\d{2})-(\d{2})-(\d{2})\.(sql|zip)$/i';
		if (1 !== preg_match($pattern, $file, $matches)) {
			return [];
		}

		if (false === checkdate((int)$matches[2], (int)$matches[3], (int)$matches[1])) {
			return [];
		}

		if ((int)$matches[4] > 23 || (int)$matches[5] > 59 || (int)$matches[6] > 59) {
			return [];
		}

		return [
			'day' => substr($file, 0, 10),
			'extension' => strtolower($matches[7]),
			'key' => substr($file, 0, -4),
		];
	}

	private function restoreBackupAction(): void
	{
		if (false === $this->validateFormToken()) {
			return;
		} elseif ($this->permissions->allowImport === false) {
			Tools::log()->error('not-allowed-import');
			return;
		}

		$dbFile = $this->request->files->get('db_file');
		if (empty($dbFile)) {
			return;
		}

		// si el archivo es .sql.gz, lo descomprimimos a .sql
		$gzExtracted = '';
		if (substr($dbFile->getClientOriginalName(), -7) === '.sql.gz') {
			$gzExtracted = $this->unzipDatabase($dbFile->getPathname());
			$sqlFile = $gzExtracted;
		} else {
			$sqlFile = $dbFile->getPathname();
		}

		if (empty($sqlFile)) {
			Tools::log()->error('no-file-received');
			return;
		}

		// normalizamos el SQL (fix de SET time_zone y fuerza ROW_FORMAT=DYNAMIC)
		$sqlFile = BackupSQL::fixSqlFile($sqlFile);

		// el .sql intermedio de la descompresión ya no es necesario
		if ($gzExtracted !== '' && $gzExtracted !== $sqlFile && file_exists($gzExtracted)) {
			unlink($gzExtracted);
		}

		if (empty($sqlFile)) {
			Tools::log()->error('no-file-received');
			return;
		}

		// comprobamos si el charset en el backup es el mismo que en el config.php
		if (false === $this->checkDbBackupCharset($sqlFile)) {
			unlink($sqlFile);
			return;
		}

		// validamos los campos de gestión del admin antes de restaurar
		$adminAction = $this->request->input('admin_action', 'none');
		if ($adminAction === 'update') {
			$newAdminPassword = $this->request->input('new_admin_password', '');
			$newAdminPassword2 = $this->request->input('new_admin_password2', '');
			if ($newAdminPassword !== $newAdminPassword2) {
				Tools::log()->error('restore-admin-passwords-mismatch');
				unlink($sqlFile);
				return;
			}

			if (strlen($newAdminPassword) < 8 || !preg_match('/[0-9]/', $newAdminPassword) || !preg_match('/[a-zA-Z]/', $newAdminPassword)) {
				Tools::log()->error('restore-admin-password-weak');
				unlink($sqlFile);
				return;
			}
		} elseif ($adminAction === 'create') {
			$newAdminNick = trim($this->request->input('new_admin_nick', ''));
			$newAdminCreatePassword = $this->request->input('new_admin_create_password', '');
			$newAdminCreatePassword2 = $this->request->input('new_admin_create_password2', '');
			if (empty($newAdminNick)) {
				Tools::log()->error('restore-admin-nick-required');
				unlink($sqlFile);
				return;
			}

			if ($newAdminCreatePassword !== $newAdminCreatePassword2) {
				Tools::log()->error('restore-admin-passwords-mismatch');
				unlink($sqlFile);
				return;
			}

			if (strlen($newAdminCreatePassword) < 8 || !preg_match('/[0-9]/', $newAdminCreatePassword) || !preg_match('/[a-zA-Z]/', $newAdminCreatePassword)) {
				Tools::log()->error('restore-admin-password-weak');
				unlink($sqlFile);
				return;
			}
		}

		// eliminamos todas las tablas; en postgresql no existe FOREIGN_KEY_CHECKS
		// y hace falta CASCADE para romper las dependencias entre claves foráneas
		$isPostgresql = Tools::config('db_type') === 'postgresql';
		if (false === $isPostgresql) {
			$this->dataBase->exec('SET FOREIGN_KEY_CHECKS=0');
		}
		foreach ($this->dataBase->getTables() as $table) {
			$sql = 'DROP TABLE ' . $this->dataBase->escapeColumn($table);
			$this->dataBase->exec($isPostgresql ? $sql . ' CASCADE' : $sql);
		}
		$this->dataBase->close();

		// importamos el backup con nuestro propio importador (no la librería vendor,
		// que parte el SQL por ";\n" y corrompe los valores con HTML/CSS/multilínea)
		try {
			$driver = $isPostgresql ? 'pgsql' : 'mysql';
			$dsn = $driver . ':host=' . Tools::config('db_host') . ';port=' . Tools::config('db_port') . ';dbname=' . Tools::config('db_name');
			$db = new PDO($dsn, Tools::config('db_user'), Tools::config('db_pass'));
			$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

			$restore = BackupSQL::restore($db, $sqlFile);
		} catch (Throwable $e) {
			$restore = $e->getMessage();
		}

		if (true !== $restore) {
			// mostramos el mensaje real del error
			$message = is_string($restore) ? $restore : '';
			Tools::log()->error('backup-restore-error', ['%error%' => $message]);

			// si el fallo es por el tamaño de fila de InnoDB, damos una pista accionable
			if (stripos($message, 'Row size too large') !== false) {
				Tools::log()->error('backup-restore-strict-mode');
			}

			$this->dataBase->connect();
			Cache::clear();
			unlink($sqlFile);
			return;
		}

		Tools::log()->notice('record-updated-correctly');
		$this->dataBase->connect();
		DbUpdater::rebuild();
		Cache::clear();
		unlink($sqlFile);

		// gestionamos el acceso del admin tras la restauración
		if ($adminAction === 'update') {
			$newAdminPassword = $this->request->input('new_admin_password', '');
			$disable2fa = (bool)$this->request->input('disable_2fa', false);
			$this->updateAdminPasswordAfterRestore($newAdminPassword, $disable2fa);
		} elseif ($adminAction === 'create') {
			$newAdminNick = trim($this->request->input('new_admin_nick', ''));
			$newAdminCreatePassword = $this->request->input('new_admin_create_password', '');
			$this->createAdminUserAfterRestore($newAdminNick, $newAdminCreatePassword);
		}

		// eliminamos las cookies
		setcookie('fsNick', '', time() - 3600, Tools::config('route', '/'));
		setcookie('fsLogkey', '', time() - 3600, Tools::config('route', '/'));
		
		$this->redirect('login');
	}

	private function restoreFilesAction(): void
	{
		if (false === $this->validateFormToken()) {
			return;
		} elseif ($this->permissions->allowImport === false) {
			Tools::log()->error('not-allowed-import');
			return;
		}

		$zipFile = $this->request->files->get('zip_file');
		if (empty($zipFile)) {
			return;
		}

		if ($this->restoreFilesFromZip($zipFile->getPathname(), $zipFile->getClientOriginalName())) {
			Tools::log()->notice('record-updated-correctly');
		}
	}

	private function restoreFilesFromZip(string $zipPath, string $zipName): bool
	{
		$zip = new ZipArchive();
		if (true !== $zip->open($zipPath)) {
			Tools::log()->error('backup-zip-open-error', ['%zipFile%' => $zipName]);
			return false;
		}

		// extraemos el contenido en una carpeta temporal limpia dentro de MyFiles/Tmp
		$tmpFolder = Tools::folder('MyFiles', 'Tmp', 'zip_backup');
		Tools::folderDelete($tmpFolder);
		Tools::folderCheckOrCreate($tmpFolder);

		if (false === $zip->extractTo($tmpFolder)) {
			$zip->close();

			// eliminamos lo que se haya podido extraer antes del error
			Tools::folderDelete($tmpFolder);
			Tools::log()->error('backup-zip-extract-error', ['%zipFile%' => $zipName]);
			return false;
		}
		$zip->close();

		$this->moveFiles($tmpFolder);

		// eliminamos la carpeta temporal
		Tools::folderDelete($tmpFolder);
		return true;
	}

	private function setConfigConstant(string $configFile, string $name, string $value): string
	{
		$definition = "define('" . $name . "', '" . $value . "');";
		$pattern = "/define\\s*\\(\\s*(['\"])" . preg_quote($name, '/')
			. "\\1\\s*,\\s*(['\"])[^'\"]*\\2\\s*\\)\\s*;/";

		if (preg_match($pattern, $configFile)) {
			return preg_replace($pattern, $definition, $configFile, 1);
		}

		$closingTagPosition = strrpos($configFile, '?>');
		if ($closingTagPosition === false) {
			$separator = str_ends_with($configFile, "\n") ? '' : PHP_EOL;
			return $configFile . $separator . $definition . PHP_EOL;
		}

		$beforeClosingTag = substr($configFile, 0, $closingTagPosition);
		$separator = str_ends_with($beforeClosingTag, "\n") ? '' : PHP_EOL;
		return $beforeClosingTag . $separator . $definition . PHP_EOL
			. substr($configFile, $closingTagPosition);
	}

	private function switchDbCharsetAction(): void
	{
		if (false === $this->validateFormToken()) {
			return;
		} elseif ($this->permissions->allowUpdate === false) {
			Tools::log()->error('not-allowed-update');
			return;
		}

		// leemos el archivo config.php
		$configFile = file_get_contents(Tools::folder('config.php'));
		if (empty($configFile)) {
			Tools::log()->error('config-file-error');
			return;
		}

		$selectedCharset = $this->request->query('charset');
		switch ($selectedCharset) {
			case 'utf8':
				$selectedCollate = 'utf8_bin';
				break;

			case 'utf8mb4':
				$selectedCollate = 'utf8mb4_unicode_520_ci';
				break;

			default:
				Tools::log()->error('config-mysql-charset-error', [
					'%config-charset%' => Tools::config('mysql_charset'),
					'%config-collate%' => Tools::config('mysql_collate'),
					'%selected-charset%' => $selectedCharset
				]);
				return;
		}

		$configFile = $this->setConfigConstant($configFile, 'FS_MYSQL_CHARSET', $selectedCharset);
		$configFile = $this->setConfigConstant($configFile, 'FS_MYSQL_COLLATE', $selectedCollate);

		// guardamos el archivo
		if (false === file_put_contents(Tools::folder('config.php'), $configFile)) {
			Tools::log()->error('record-save-error');
			return;
		}

		$this->current_charset = $selectedCharset;
		Tools::log()->notice('record-updated-correctly');
	}

	private function unzipDatabase(string $gzFilePath): string
	{
		// abrimos el archivo .sql.gz
		$gzFile = gzopen($gzFilePath, 'r');
		if (false === $gzFile) {
			Tools::log()->error('record-save-error');
			return '';
		}

		// creamos el archivo .sql
		$name = substr($gzFilePath, 0, -3);
		$sqlFile = fopen($name, 'w');
		if (false === $sqlFile) {
			gzclose($gzFile);
			Tools::log()->error('record-save-error');
			return '';
		}

		// copiamos el contenido del archivo .sql.gz al archivo .sql
		// (comparación estricta: un último trozo "0" es falsy y truncaría el archivo)
		while (($buffer = gzread($gzFile, 4096)) !== false && $buffer !== '') {
			fwrite($sqlFile, $buffer);
		}

		// cerramos los archivos
		gzclose($gzFile);
		fclose($sqlFile);

		return $name;
	}

	private function updateAdminPasswordAfterRestore(string $newPassword, bool $disable2fa = false): void
	{
		// buscamos primero el usuario con nick 'admin'
		$user = new User();
		if (false === $user->load('admin')) {
			// si no existe, buscamos cualquier usuario con permisos de administrador
			$users = $user->all();
			$adminUser = null;
			foreach ($users as $u) {
				if ($u->admin) {
					$adminUser = $u;
					break;
				}
			}

			if (null === $adminUser) {
				Tools::log()->warning('restore-no-admin-found');
				return;
			}

			$user = $adminUser;
		}

		// actualizamos la contraseña
		if (false === $user->setPassword($newPassword)) {
			Tools::log()->error('restore-admin-password-weak');
			return;
		}

		// desactivamos la autenticación en dos pasos si se ha solicitado
		if ($disable2fa) {
			$user->two_factor_enabled = false;
			$user->two_factor_secret_key = null;
		}

		if (false === $user->save()) {
			Tools::log()->error('record-save-error');
			return;
		}

		Tools::log()->notice('restore-admin-password-updated');
	}
}
